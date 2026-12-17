<?php

declare(strict_types=1);

namespace App\Application\Ventas;

use App\Application\ProductosVenta\RegistrarSalidaPorVenta;
use App\Domain\Enums\TipoComprobante;
use App\Domain\Enums\TipoDocumentoCliente;
use App\Domain\Exceptions\VentaStockInsuficienteException;
use App\Domain\Repositories\SerieComprobanteRepositorio;
use App\Domain\Repositories\VentaRepositorio;
use App\Domain\ValueObjects\FaltanteProducto;
use App\Domain\Venta;
use App\Domain\VentaLinea;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * EXTENSIÓN PROPUESTA (Fase 3, pendiente de validar con el interesado): calcula las líneas con
 * CalcularLineasVenta y:
 * - si alguna línea no alcanza, BLOQUEA con VentaStockInsuficienteException (mismo criterio que
 *   StockInsuficienteException) con el detalle exacto de qué falta y cuánto — ANTES de reservar
 *   ningún correlativo, para no consumir un número por una venta que nunca se registra;
 * - si alcanza, registra la venta y descuenta el stock de cada línea con RegistrarSalidaPorVenta
 *   (Fase 2) — todo en una transacción: no puede quedar stock descontado sin venta registrada.
 *
 * El total se acumula con bcmath, nunca con el operador `+` de float, y se redondea a 2
 * decimales una sola vez, al final.
 *
 * EXTENSIÓN PROPUESTA (Fase 4, pendiente de validar con el interesado): el tipo de comprobante se
 * deriva del documento del cliente (RUC → FACTURA, cualquier otro caso → BOLETA) y el correlativo
 * se reserva DENTRO de la misma transacción que guarda la venta (ver SerieComprobanteRepositorio):
 * si algo falla después de reservarlo, la transacción entera se revierte y el número no se
 * consume.
 */
final readonly class RegistrarVenta
{
    public function __construct(
        private VentaRepositorio $ventas,
        private CalcularLineasVenta $calcularLineas,
        private RegistrarSalidaPorVenta $registrarSalida,
        private SerieComprobanteRepositorio $series,
    ) {}

    /** @param list<array{productoVentaId: string, cantidad: int}> $lineas */
    public function ejecutar(
        ?TipoDocumentoCliente $tipoDocumentoCliente,
        ?string $numeroDocumentoCliente,
        ?string $nombreCliente,
        ?string $direccionCliente,
        array $lineas,
        \DateTimeImmutable $fecha,
        string $usuarioId,
        // Id fijado por quien llama (la app móvil, PUT /api/v1/ventas/{id}): reintentar tras
        // perder la respuesta no registra dos ventas. Sin él se genera uno nuevo, como siempre.
        ?string $id = null,
    ): Venta {
        $lineasCalculadas = $this->calcularLineas->ejecutar($lineas);

        $faltantes = array_values(array_filter($lineasCalculadas, fn ($l) => ! $l->alcanza()));

        if ($faltantes !== []) {
            throw new VentaStockInsuficienteException(array_map(
                fn ($l) => new FaltanteProducto(
                    productoVentaId: $l->productoVentaId,
                    nombreProducto: $l->nombreProducto,
                    cantidadNecesaria: $l->cantidad,
                    cantidadDisponible: $l->cantidadDisponible,
                ),
                $faltantes,
            ));
        }

        $ventaLineas = [];
        $totalAcumulado = '0';

        foreach ($lineasCalculadas as $l) {
            $ventaLineas[] = new VentaLinea(
                id: (string) Str::uuid(),
                productoVentaId: $l->productoVentaId,
                cantidad: $l->cantidad,
                precioAplicado: $l->precioAplicado,
                tipoPrecio: $l->tipoPrecio,
                subtotal: $l->subtotal,
                tipoAfectacionIgv: $l->tipoAfectacionIgv,
                tasaIgv: $l->tasaIgv,
            );
            $totalAcumulado = bcadd($totalAcumulado, (string) $l->subtotal, 8);
        }

        $tipoComprobante = $tipoDocumentoCliente === TipoDocumentoCliente::RUC
            ? TipoComprobante::FACTURA
            : TipoComprobante::BOLETA;

        return DB::transaction(function () use (
            $tipoDocumentoCliente,
            $numeroDocumentoCliente,
            $nombreCliente,
            $direccionCliente,
            $ventaLineas,
            $lineasCalculadas,
            $totalAcumulado,
            $tipoComprobante,
            $fecha,
            $usuarioId,
            $id,
        ) {
            ['serie' => $serie, 'correlativo' => $correlativo] = $this->series->reservarSiguienteCorrelativo($tipoComprobante);

            $venta = new Venta(
                id: $id ?? (string) Str::uuid(),
                fecha: $fecha,
                tipoDocumentoCliente: $tipoDocumentoCliente,
                numeroDocumentoCliente: $numeroDocumentoCliente,
                nombreCliente: $nombreCliente,
                direccionCliente: $direccionCliente,
                lineas: $ventaLineas,
                total: round((float) $totalAcumulado, 2),
                anulada: false,
                usuarioId: $usuarioId,
                motivoAnulacion: null,
                usuarioAnulacionId: null,
                fechaAnulacion: null,
                tipoComprobante: $tipoComprobante,
                serie: $serie,
                correlativo: $correlativo,
            );

            $this->ventas->guardar($venta);

            foreach ($lineasCalculadas as $l) {
                $this->registrarSalida->ejecutar($l->productoVentaId, $l->cantidad, $fecha, $venta->id);
            }

            return $venta;
        });
    }
}
