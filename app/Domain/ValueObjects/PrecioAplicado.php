<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

use App\Domain\Enums\TipoPrecioVenta;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): resultado de
 * App\Domain\ProductoVenta::precioParaCantidad() — qué precio corresponde a una cantidad
 * vendida y de qué tipo era (unitario o mayorista). La Fase 3 (Ventas) copiará ambos valores en
 * la línea de venta, para que un cambio de precio posterior no altere una venta ya registrada.
 */
final readonly class PrecioAplicado
{
    public function __construct(
        public float $precio,
        public TipoPrecioVenta $tipo,
    ) {}
}
