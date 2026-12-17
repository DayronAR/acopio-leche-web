<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

/**
 * EXTENSIÓN PROPUESTA (Fase 3, pendiente de validar con el interesado): una fila del detalle de
 * VentaStockInsuficienteException — qué producto de venta falta, cuánto se pidió y cuánto hay.
 */
final readonly class FaltanteProducto
{
    public function __construct(
        public string $productoVentaId,
        public string $nombreProducto,
        public int $cantidadNecesaria,
        public int $cantidadDisponible,
    ) {}

    public function cantidadFaltante(): int
    {
        return $this->cantidadNecesaria - $this->cantidadDisponible;
    }
}
