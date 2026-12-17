<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

use App\Domain\ValueObjects\FaltanteAnulacionCompra;

/**
 * Bloquea AnularCompra cuando el stock actual de algún insumo de la compra ya es menor a lo que
 * esa compra aportó (parte ya se consumió o se vendió) — carga el detalle completo (no solo el
 * primero), mismo criterio que VentaStockInsuficienteException.
 */
final class StockInsumoInsuficienteParaAnularCompraException extends \DomainException
{
    /** @param list<FaltanteAnulacionCompra> $faltantes */
    public function __construct(
        public readonly array $faltantes,
    ) {
        $detalle = implode('; ', array_map(
            fn (FaltanteAnulacionCompra $f) => "{$f->nombreInsumo}: aportó {$f->cantidadAportada}, hay {$f->cantidadDisponible} (faltan {$f->cantidadFaltante()})",
            $this->faltantes,
        ));

        parent::__construct("No se puede anular: ya se consumió parte del stock que esta compra aportó — {$detalle}.");
    }
}
