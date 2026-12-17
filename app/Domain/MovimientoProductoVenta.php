<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Enums\TipoMovimientoProducto;

/**
 * EXTENSIÓN PROPUESTA (Fase 2/3, pendiente de validar con el interesado): historial de stock de
 * un ProductoVenta con origen=RECETA (ver App\Domain\ProductoVenta::$stockPropio) — mismo
 * espíritu que MovimientoInsumo, pero para el producto terminado en vez del insumo.
 * `produccionDerivadoId` solo aplica a PRODUCCION/REVERSION_PRODUCCION; `ventaId` solo a
 * VENTA/REVERSION_VENTA — nunca ambos a la vez.
 */
final readonly class MovimientoProductoVenta
{
    public function __construct(
        public string $id,
        public string $productoVentaId,
        public TipoMovimientoProducto $tipo,
        public int $cantidad,
        public ?string $produccionDerivadoId,
        public ?string $ventaId,
        public \DateTimeImmutable $fecha,
    ) {
        if ($this->cantidad <= 0) {
            throw new \InvalidArgumentException('La cantidad de un movimiento de producto de venta debe ser mayor a cero');
        }
    }
}
