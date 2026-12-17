<?php

declare(strict_types=1);

namespace App\Application\ProductosVenta;

use App\Domain\Enums\TipoMovimientoProducto;
use App\Domain\MovimientoProductoVenta;
use App\Domain\ProductoVenta;
use App\Domain\Repositories\MovimientoProductoVentaRepositorio;
use App\Domain\Repositories\ProduccionDerivadoRepositorio;
use App\Domain\Repositories\ProductoVentaRepositorio;
use Illuminate\Support\Str;

/**
 * Suma al stock del producto lo que se produjo de su receta ANTES de que el producto existiera
 * (la producción solo suma si la receta ya tiene producto de venta, y el producto nace recién al
 * guardar el precio en la ficha técnica). Cada línea que todavía no le sumó stock deja su
 * MovimientoProductoVenta(PRODUCCION), así anular esa producción después funciona igual que con
 * cualquier otra. Idempotente: una producción que ya sumó no vuelve a sumar.
 */
final readonly class SumarProduccionesSinStock
{
    public function __construct(
        private ProductoVentaRepositorio $productos,
        private ProduccionDerivadoRepositorio $producciones,
        private MovimientoProductoVentaRepositorio $movimientos,
    ) {}

    public function ejecutar(ProductoVenta $producto): ProductoVenta
    {
        $sumado = 0;

        foreach ($this->producciones->listarLineasVigentesDeReceta($producto->recetaId) as $linea) {
            if ($this->movimientos->produccionYaSumoStock($producto->id, $linea['produccionId'])) {
                continue;
            }

            $this->movimientos->guardar(new MovimientoProductoVenta(
                id: (string) Str::uuid(),
                productoVentaId: $producto->id,
                tipo: TipoMovimientoProducto::PRODUCCION,
                cantidad: $linea['cantidad'],
                produccionDerivadoId: $linea['produccionId'],
                ventaId: null,
                fecha: $linea['fecha'],
            ));
            $sumado += $linea['cantidad'];
        }

        if ($sumado === 0) {
            return $producto;
        }

        $actualizado = $producto->conStockPropio($producto->stockPropio + $sumado);
        $this->productos->guardar($actualizado);

        return $actualizado;
    }
}
