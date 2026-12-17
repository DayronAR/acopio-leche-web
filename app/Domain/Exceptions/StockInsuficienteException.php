<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

use App\Domain\ValueObjects\FaltanteInsumo;

/**
 * Bloquea el registro de una producción cuando el stock no alcanza (decisión de alcance: nunca
 * se permite stock negativo). Carga la lista completa de faltantes para que la pantalla los
 * muestre todos de una vez, no uno a la vez a fuerza de reintentos.
 */
final class StockInsuficienteException extends \DomainException
{
    /** @param list<FaltanteInsumo> $faltantes */
    public function __construct(
        public readonly array $faltantes,
    ) {
        $nombres = implode(', ', array_map(fn (FaltanteInsumo $f) => $f->nombreInsumo, $this->faltantes));

        parent::__construct("Stock insuficiente para producir: {$nombres}.");
    }
}
