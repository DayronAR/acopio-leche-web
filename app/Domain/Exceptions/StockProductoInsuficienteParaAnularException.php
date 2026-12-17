<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

/**
 * Bloquea anular una ProduccionDerivado cuando el ProductoVenta vinculado a su receta ya no
 * tiene suficiente stock propio para reponer lo que esa producción aportó — significa que parte
 * ya se vendió.
 */
final class StockProductoInsuficienteParaAnularException extends \DomainException
{
    public function __construct(
        public readonly string $nombreProducto,
        public readonly int $cantidadAportada,
        public readonly int $stockDisponible,
    ) {
        $faltante = $cantidadAportada - $stockDisponible;

        parent::__construct("No se puede anular: esta producción aportó {$cantidadAportada} unidades de «{$nombreProducto}», pero solo hay {$stockDisponible} en stock (ya se vendieron {$faltante}).");
    }
}
