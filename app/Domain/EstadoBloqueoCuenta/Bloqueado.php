<?php

declare(strict_types=1);

namespace App\Domain\EstadoBloqueoCuenta;

/** Traducido desde `data class Bloqueado(minutosRestantes: Int)`. */
final readonly class Bloqueado implements EstadoBloqueoCuenta
{
    public function __construct(
        public int $minutosRestantes,
    ) {}
}
