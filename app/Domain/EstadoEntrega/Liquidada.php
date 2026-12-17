<?php

declare(strict_types=1);

namespace App\Domain\EstadoEntrega;

/** Traducido desde `data class Liquidada(liquidacionId: String)`. */
final readonly class Liquidada implements EstadoEntrega
{
    public function __construct(
        public string $liquidacionId,
    ) {}
}
