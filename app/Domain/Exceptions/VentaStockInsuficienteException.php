<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

use App\Domain\ValueObjects\FaltanteProducto;

/**
 * Bloquea registrar una venta cuando alguna de sus líneas pide más de lo disponible. Carga la
 * lista completa de faltantes (no solo el primero) para que la pantalla los muestre todos de una
 * vez — mismo criterio que StockInsuficienteException.
 */
final class VentaStockInsuficienteException extends \DomainException
{
    /** @param list<FaltanteProducto> $faltantes */
    public function __construct(
        public readonly array $faltantes,
    ) {
        $nombres = implode(', ', array_map(fn (FaltanteProducto $f) => $f->nombreProducto, $this->faltantes));

        parent::__construct("Stock insuficiente para vender: {$nombres}.");
    }
}
