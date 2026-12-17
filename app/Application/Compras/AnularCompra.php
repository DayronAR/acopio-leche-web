<?php

declare(strict_types=1);

namespace App\Application\Compras;

use App\Domain\Exceptions\CompraYaAnuladaException;
use App\Domain\Exceptions\RegistroNoEncontradoException;
use App\Domain\Exceptions\StockInsumoInsuficienteParaAnularCompraException;
use App\Domain\InsumoLacteo;
use App\Domain\MovimientoInsumo;
use App\Domain\Repositories\CompraRepositorio;
use App\Domain\Repositories\InsumoLacteoRepositorio;
use App\Domain\Repositories\MovimientoInsumoRepositorio;
use App\Domain\TipoMovimiento\Ingreso;
use App\Domain\TipoMovimiento\ReversionCompra;
use App\Domain\ValueObjects\CostoPromedioPonderado;
use App\Domain\ValueObjects\FaltanteAnulacionCompra;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): anula una compra (baja
 * lógica, nunca se borra): repone el stock que había aportado cada línea con movimientos de
 * ReversionCompra — nunca borrando ni tocando el IngresoCompra original — y RECALCULA el costo
 * promedio ponderado de cada insumo afectado.
 *
 * Bloquea con el detalle exacto si el stock actual de algún insumo ya es menor a lo que esa
 * línea aportó (parte ya se consumió/vendió) — se valida TODO antes de tocar nada (todo o nada).
 *
 * El recálculo del precio: las salidas (consumos, ventas) nunca alteran el promedio ponderado de
 * lo que queda — solo restan cantidad, valorada al promedio vigente en ese momento (criterio
 * contable estándar del costo promedio móvil). Por eso, recalcular tras anular una compra solo
 * necesita recorrer los INGRESOS vigentes del insumo (el ingreso inicial + cada IngresoCompra no
 * anulada, en orden cronológico) y reaplicar el promedio ponderado secuencialmente — sin tocar
 * el historial de consumos/ventas para nada.
 */
final readonly class AnularCompra
{
    public function __construct(
        private CompraRepositorio $compras,
        private InsumoLacteoRepositorio $insumos,
        private MovimientoInsumoRepositorio $movimientos,
    ) {}

    public function ejecutar(string $id, string $motivo, string $usuarioId, \DateTimeImmutable $fecha): void
    {
        $compra = $this->compras->buscarPorId($id);

        if ($compra === null) {
            throw new RegistroNoEncontradoException('la compra', $id);
        }

        if ($compra->anulada) {
            throw new CompraYaAnuladaException($id);
        }

        $faltantes = [];
        foreach ($compra->lineas as $linea) {
            $insumo = $this->insumos->buscarPorId($linea->insumoId)
                ?? throw new RegistroNoEncontradoException('el insumo', $linea->insumoId);

            if ($insumo->cantidadDisponible < $linea->cantidad) {
                $faltantes[] = new FaltanteAnulacionCompra(
                    insumoId: $insumo->id,
                    nombreInsumo: $insumo->nombreInsumo,
                    cantidadAportada: $linea->cantidad,
                    cantidadDisponible: $insumo->cantidadDisponible,
                );
            }
        }

        if ($faltantes !== []) {
            throw new StockInsumoInsuficienteParaAnularCompraException($faltantes);
        }

        DB::transaction(function () use ($compra, $motivo, $usuarioId, $fecha) {
            $insumoIdsAfectados = [];

            foreach ($compra->lineas as $linea) {
                $insumo = $this->insumos->buscarPorId($linea->insumoId);

                $this->insumos->guardar(new InsumoLacteo(
                    id: $insumo->id,
                    nombreInsumo: $insumo->nombreInsumo,
                    cantidadDisponible: $insumo->cantidadDisponible - $linea->cantidad,
                    unidadMedida: $insumo->unidadMedida,
                    precioPorUnidad: $insumo->precioPorUnidad,
                    stockMinimo: $insumo->stockMinimo,
                    activo: $insumo->activo,
                    fechaIngreso: $insumo->fechaIngreso,
                    origenIngreso: $insumo->origenIngreso,
                ));

                $this->movimientos->guardar(new MovimientoInsumo(
                    id: (string) Str::uuid(),
                    insumoId: $linea->insumoId,
                    cantidad: $linea->cantidad,
                    tipo: new ReversionCompra($compra->id),
                    fecha: $fecha,
                ));

                $insumoIdsAfectados[$linea->insumoId] = true;
            }

            $this->compras->guardar($compra->conAnulacion($motivo, $usuarioId, $fecha));

            foreach (array_keys($insumoIdsAfectados) as $insumoId) {
                $this->recalcularPrecioPromedio($insumoId);
            }
        });
    }

    private function recalcularPrecioPromedio(string $insumoId): void
    {
        $insumo = $this->insumos->buscarPorId($insumoId);

        /** @var list<array{fecha: \DateTimeImmutable, cantidad: float, precio: float}> $entradas */
        $entradas = [];

        foreach ($this->movimientos->listarPorInsumo($insumoId) as $movimiento) {
            if ($movimiento->tipo instanceof Ingreso) {
                $entradas[] = ['fecha' => $movimiento->fecha, 'cantidad' => $movimiento->cantidad, 'precio' => $movimiento->tipo->precioUnitario];
            }
        }

        foreach ($this->compras->listarVigentesPorInsumoOrdenadasPorFecha($insumoId) as $compraVigente) {
            foreach ($compraVigente->lineas as $lineaVigente) {
                if ($lineaVigente->insumoId !== $insumoId) {
                    continue;
                }

                $entradas[] = ['fecha' => $compraVigente->fecha, 'cantidad' => $lineaVigente->cantidad, 'precio' => $lineaVigente->costoUnitario];
            }
        }

        if ($entradas === []) {
            return;
        }

        usort($entradas, fn (array $a, array $b) => $a['fecha'] <=> $b['fecha']);

        $cantidadAcumulada = 0.0;
        $precioPromedio = 0.0;

        foreach ($entradas as $entrada) {
            $precioPromedio = CostoPromedioPonderado::calcular(
                cantidadActual: $cantidadAcumulada,
                precioActual: $precioPromedio,
                cantidadNueva: $entrada['cantidad'],
                precioNuevo: $entrada['precio'],
            );
            $cantidadAcumulada += $entrada['cantidad'];
        }

        $this->insumos->guardar(new InsumoLacteo(
            id: $insumo->id,
            nombreInsumo: $insumo->nombreInsumo,
            cantidadDisponible: $insumo->cantidadDisponible,
            unidadMedida: $insumo->unidadMedida,
            precioPorUnidad: $precioPromedio,
            stockMinimo: $insumo->stockMinimo,
            activo: $insumo->activo,
            fechaIngreso: $insumo->fechaIngreso,
            origenIngreso: $insumo->origenIngreso,
        ));
    }
}
