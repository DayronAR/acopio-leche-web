<?php

declare(strict_types=1);

namespace App\Application\Compras;

use App\Domain\Compra;
use App\Domain\Enums\OrigenIngresoInsumo;
use App\Domain\Exceptions\InsumoInactivoException;
use App\Domain\Exceptions\InsumoOrigenIncorrectoException;
use App\Domain\Exceptions\RegistroNoEncontradoException;
use App\Domain\InsumoLacteo;
use App\Domain\LineaCompra;
use App\Domain\MovimientoInsumo;
use App\Domain\Repositories\CompraRepositorio;
use App\Domain\Repositories\InsumoLacteoRepositorio;
use App\Domain\Repositories\MovimientoInsumoRepositorio;
use App\Domain\TipoMovimiento\IngresoCompra;
use App\Domain\ValueObjects\CostoPromedioPonderado;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Registra una compra de insumos — una línea por insumo, cada una genera un MovimientoInsumo
 * IngresoCompra y RECALCULA el costo promedio ponderado de ese insumo (ver
 * App\Domain\ValueObjects\CostoPromedioPonderado), todo en una transacción.
 *
 * No se permite comprar un insumo dado de baja, ni uno de origen ACOPIO (la leche no se compra
 * con comprobante — ver RegistrarIngresoDesdeAcopio).
 */
final readonly class RegistrarCompra
{
    public function __construct(
        private CompraRepositorio $compras,
        private InsumoLacteoRepositorio $insumos,
        private MovimientoInsumoRepositorio $movimientos,
    ) {}

    /** @param list<array{insumoId: string, cantidad: float, costoUnitario: float}> $lineas */
    public function ejecutar(
        string $numeroComprobante,
        array $lineas,
        \DateTimeImmutable $fecha,
        string $usuarioId,
    ): Compra {
        $lineasCompra = [];

        foreach ($lineas as $linea) {
            $insumo = $this->insumos->buscarPorId($linea['insumoId'])
                ?? throw new RegistroNoEncontradoException('el insumo', $linea['insumoId']);

            if (! $insumo->activo) {
                throw new InsumoInactivoException([$insumo->nombreInsumo]);
            }

            if ($insumo->origenIngreso !== OrigenIngresoInsumo::COMPRA) {
                throw new InsumoOrigenIncorrectoException($insumo->nombreInsumo, $insumo->origenIngreso, OrigenIngresoInsumo::COMPRA);
            }

            $subtotal = round((float) bcmul((string) $linea['cantidad'], (string) $linea['costoUnitario'], 8), 2);

            $lineasCompra[] = new LineaCompra(
                id: (string) Str::uuid(),
                insumoId: $insumo->id,
                cantidad: $linea['cantidad'],
                costoUnitario: $linea['costoUnitario'],
                subtotal: $subtotal,
            );
        }

        $compra = new Compra(
            id: (string) Str::uuid(),
            fecha: $fecha,
            numeroComprobante: $numeroComprobante,
            lineas: $lineasCompra,
            anulada: false,
            usuarioId: $usuarioId,
            motivoAnulacion: null,
            usuarioAnulacionId: null,
            fechaAnulacion: null,
        );

        DB::transaction(function () use ($compra) {
            $this->compras->guardar($compra);

            foreach ($compra->lineas as $linea) {
                $insumoActual = $this->insumos->buscarPorId($linea->insumoId);

                $nuevoPrecio = CostoPromedioPonderado::calcular(
                    cantidadActual: $insumoActual->cantidadDisponible,
                    precioActual: $insumoActual->precioPorUnidad,
                    cantidadNueva: $linea->cantidad,
                    precioNuevo: $linea->costoUnitario,
                );

                $this->insumos->guardar(new InsumoLacteo(
                    id: $insumoActual->id,
                    nombreInsumo: $insumoActual->nombreInsumo,
                    cantidadDisponible: $insumoActual->cantidadDisponible + $linea->cantidad,
                    unidadMedida: $insumoActual->unidadMedida,
                    precioPorUnidad: $nuevoPrecio,
                    stockMinimo: $insumoActual->stockMinimo,
                    activo: $insumoActual->activo,
                    fechaIngreso: $insumoActual->fechaIngreso,
                    origenIngreso: $insumoActual->origenIngreso,
                ));

                $this->movimientos->guardar(new MovimientoInsumo(
                    id: (string) Str::uuid(),
                    insumoId: $linea->insumoId,
                    cantidad: $linea->cantidad,
                    tipo: new IngresoCompra(compraId: $compra->id, costoUnitario: $linea->costoUnitario),
                    fecha: $compra->fecha,
                ));
            }
        });

        return $compra;
    }
}
