<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

/** Bloquea vender más unidades de un ProductoVenta (origen RECETA) que las que tiene en stock propio. */
final class StockProductoInsuficienteException extends \DomainException
{
    public function __construct(
        public readonly string $nombreProducto,
        public readonly int $cantidadNecesaria,
        public readonly int $cantidadDisponible,
    ) {
        parent::__construct("Stock insuficiente de «{$nombreProducto}»: se pidieron {$cantidadNecesaria}, hay {$cantidadDisponible} disponibles.");
    }
}
