<?php

declare(strict_types=1);

namespace App\Application\ProductosVenta;

use App\Domain\Enums\TipoMovimientoProducto;
use App\Domain\Exceptions\ProductoVentaNoConfiguradoException;
use App\Domain\Exceptions\RegistroNoEncontradoException;
use App\Domain\Exceptions\StockProductoInsuficienteException;
use App\Domain\MovimientoProductoVenta;
use App\Domain\Repositories\MovimientoProductoVentaRepositorio;
use App\Domain\Repositories\ProductoVentaRepositorio;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Descuenta el stock propio del ProductoVenta que corresponde a la venta — el "motor" de stock
 * que RegistrarVenta llama por cada línea de una venta real. Deja un MovimientoProductoVenta(VENTA)
 * con `ventaId` para trazabilidad.
 */
final readonly class RegistrarSalidaPorVenta
{
    public function __construct(
        private ProductoVentaRepositorio $productos,
        private MovimientoProductoVentaRepositorio $movimientosProducto,
    ) {}

    public function ejecutar(string $productoVentaId, int $cantidad, \DateTimeImmutable $fecha, string $ventaId): void
    {
        $producto = $this->productos->buscarPorId($productoVentaId)
            ?? throw new RegistroNoEncontradoException('el producto de venta', $productoVentaId);

        if (! $producto->esVendible()) {
            throw new ProductoVentaNoConfiguradoException($producto->nombre);
        }

        if ($producto->stockPropio < $cantidad) {
            throw new StockProductoInsuficienteException($producto->nombre, $cantidad, $producto->stockPropio);
        }

        DB::transaction(function () use ($producto, $cantidad, $fecha, $ventaId) {
            $this->productos->guardar($producto->conStockPropio($producto->stockPropio - $cantidad));

            $this->movimientosProducto->guardar(new MovimientoProductoVenta(
                id: (string) Str::uuid(),
                productoVentaId: $producto->id,
                tipo: TipoMovimientoProducto::VENTA,
                cantidad: $cantidad,
                produccionDerivadoId: null,
                ventaId: $ventaId,
                fecha: $fecha,
            ));
        });
    }
}
