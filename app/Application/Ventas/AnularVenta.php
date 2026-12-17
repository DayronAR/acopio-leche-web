<?php

declare(strict_types=1);

namespace App\Application\Ventas;

use App\Domain\Enums\TipoMovimientoProducto;
use App\Domain\Exceptions\RegistroNoEncontradoException;
use App\Domain\Exceptions\VentaYaAnuladaException;
use App\Domain\MovimientoProductoVenta;
use App\Domain\Repositories\MovimientoProductoVentaRepositorio;
use App\Domain\Repositories\ProductoVentaRepositorio;
use App\Domain\Repositories\VentaRepositorio;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Anula una venta (baja lógica, nunca se borra): repone el stock propio de cada producto vendido
 * con movimientos de reversión — nunca borrando ni tocando el movimiento de VENTA original, para
 * que el historial cuente la verdad completa. El motivo es obligatorio (lo exige
 * App\Domain\Venta::conAnulacion()).
 */
final readonly class AnularVenta
{
    public function __construct(
        private VentaRepositorio $ventas,
        private ProductoVentaRepositorio $productos,
        private MovimientoProductoVentaRepositorio $movimientosProducto,
    ) {}

    public function ejecutar(string $id, string $motivo, string $usuarioId, \DateTimeImmutable $fecha): void
    {
        $venta = $this->ventas->buscarPorId($id);

        if ($venta === null) {
            throw new RegistroNoEncontradoException('la venta', $id);
        }

        if ($venta->anulada) {
            throw new VentaYaAnuladaException($id);
        }

        DB::transaction(function () use ($venta, $motivo, $usuarioId, $fecha) {
            foreach ($venta->lineas as $linea) {
                $producto = $this->productos->buscarPorId($linea->productoVentaId)
                    ?? throw new RegistroNoEncontradoException('el producto de venta', $linea->productoVentaId);

                $this->productos->guardar($producto->conStockPropio($producto->stockPropio + $linea->cantidad));

                $this->movimientosProducto->guardar(new MovimientoProductoVenta(
                    id: (string) Str::uuid(),
                    productoVentaId: $producto->id,
                    tipo: TipoMovimientoProducto::REVERSION_VENTA,
                    cantidad: $linea->cantidad,
                    produccionDerivadoId: null,
                    ventaId: $venta->id,
                    fecha: $fecha,
                ));
            }

            $this->ventas->guardar($venta->conAnulacion($motivo, $usuarioId, $fecha));
        });
    }
}
