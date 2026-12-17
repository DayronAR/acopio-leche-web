<?php

declare(strict_types=1);

namespace App\Application\ProduccionDerivados;

use App\Domain\DetalleProduccionDerivado;
use App\Domain\Enums\TipoMovimientoProducto;
use App\Domain\Exceptions\ProduccionYaAnuladaException;
use App\Domain\Exceptions\RegistroNoEncontradoException;
use App\Domain\Exceptions\StockProductoInsuficienteParaAnularException;
use App\Domain\InsumoLacteo;
use App\Domain\MovimientoInsumo;
use App\Domain\MovimientoProductoVenta;
use App\Domain\ProduccionDerivado;
use App\Domain\Repositories\InsumoLacteoRepositorio;
use App\Domain\Repositories\MovimientoInsumoRepositorio;
use App\Domain\Repositories\MovimientoProductoVentaRepositorio;
use App\Domain\Repositories\ProduccionDerivadoRepositorio;
use App\Domain\Repositories\ProductoVentaRepositorio;
use App\Domain\TipoMovimiento\Reversion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Anula UNA línea (una receta) de la producción del día — baja lógica, nunca se borra: repone el
 * stock que esa línea había consumido con movimientos de Reversión — nunca borrando ni tocando
 * el Consumo original, para que el historial cuente la verdad completa ("se produjo, y luego se
 * anuló"), no solo el resultado neto. La Reversión no toca InsumoLacteo::precioPorUnidad (no es
 * una compra). El resto de las líneas de la misma producción queda intacto: la anulación es
 * receta por receta (decisión confirmada por el usuario), nunca de la producción entera.
 *
 * Si la receta de la línea tiene un ProductoVenta vinculado, no se puede anular si su stock
 * propio ya bajó de lo que esta línea aportó (StockProductoInsuficienteParaAnularException) —
 * significa que parte ya se vendió. Si alcanza, también se le resta el stock propio y se deja un
 * MovimientoProductoVenta(REVERSION_PRODUCCION).
 */
final readonly class AnularProduccionDerivado
{
    public function __construct(
        private ProduccionDerivadoRepositorio $producciones,
        private InsumoLacteoRepositorio $insumos,
        private MovimientoInsumoRepositorio $movimientos,
        private ProductoVentaRepositorio $productos,
        private MovimientoProductoVentaRepositorio $movimientosProducto,
    ) {}

    public function ejecutar(string $produccionId, string $detalleId, \DateTimeImmutable $fecha): void
    {
        $produccion = $this->producciones->buscarPorId($produccionId);

        if ($produccion === null) {
            throw new RegistroNoEncontradoException('la producción', $produccionId);
        }

        $linea = null;

        foreach ($produccion->detalle as $candidata) {
            if ($candidata->id === $detalleId) {
                $linea = $candidata;
                break;
            }
        }

        if ($linea === null) {
            throw new RegistroNoEncontradoException('la línea de producción', $detalleId);
        }

        if ($linea->anulada) {
            throw new ProduccionYaAnuladaException($detalleId);
        }

        $productoVinculado = $this->productos->buscarPorRecetaId($linea->recetaId);

        // Una producción registrada antes de que la receta tuviera producto de venta nunca le
        // sumó stock: anularla solo repone insumos, no le resta nada al producto.
        if ($productoVinculado !== null && ! $this->movimientosProducto->produccionYaSumoStock($productoVinculado->id, $produccion->id)) {
            $productoVinculado = null;
        }

        if ($productoVinculado !== null && $productoVinculado->stockPropio < $linea->cantidadUnidadesProducidas) {
            throw new StockProductoInsuficienteParaAnularException(
                $productoVinculado->nombre,
                $linea->cantidadUnidadesProducidas,
                $productoVinculado->stockPropio,
            );
        }

        DB::transaction(function () use ($produccion, $linea, $fecha, $productoVinculado) {
            foreach ($linea->consumos as $consumo) {
                $insumo = $this->insumos->buscarPorId($consumo->insumoId)
                    ?? throw new RegistroNoEncontradoException('el insumo', $consumo->insumoId);

                $this->insumos->guardar(new InsumoLacteo(
                    id: $insumo->id,
                    nombreInsumo: $insumo->nombreInsumo,
                    cantidadDisponible: $insumo->cantidadDisponible + $consumo->cantidadConsumida,
                    unidadMedida: $insumo->unidadMedida,
                    precioPorUnidad: $insumo->precioPorUnidad,
                    stockMinimo: $insumo->stockMinimo,
                    activo: $insumo->activo,
                    fechaIngreso: $insumo->fechaIngreso,
                    origenIngreso: $insumo->origenIngreso,
                ));

                $this->movimientos->guardar(new MovimientoInsumo(
                    id: (string) Str::uuid(),
                    insumoId: $insumo->id,
                    cantidad: $consumo->cantidadConsumida,
                    tipo: new Reversion($linea->id),
                    fecha: $fecha,
                ));
            }

            $lineaAnulada = $linea->conAnulacion();

            $this->producciones->guardar(new ProduccionDerivado(
                id: $produccion->id,
                codigoLote: $produccion->codigoLote,
                fechaProduccion: $produccion->fechaProduccion,
                responsableId: $produccion->responsableId,
                observaciones: $produccion->observaciones,
                detalle: array_map(
                    fn (DetalleProduccionDerivado $d) => $d->id === $linea->id ? $lineaAnulada : $d,
                    $produccion->detalle,
                ),
            ));

            if ($productoVinculado !== null) {
                $this->productos->guardar($productoVinculado->conStockPropio($productoVinculado->stockPropio - $linea->cantidadUnidadesProducidas));

                $this->movimientosProducto->guardar(new MovimientoProductoVenta(
                    id: (string) Str::uuid(),
                    productoVentaId: $productoVinculado->id,
                    tipo: TipoMovimientoProducto::REVERSION_PRODUCCION,
                    cantidad: $linea->cantidadUnidadesProducidas,
                    produccionDerivadoId: $produccion->id,
                    ventaId: null,
                    fecha: $fecha,
                ));
            }
        });
    }
}
