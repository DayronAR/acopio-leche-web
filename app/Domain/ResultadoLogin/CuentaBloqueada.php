<?php

declare(strict_types=1);

namespace App\Domain\ResultadoLogin;

final readonly class CuentaBloqueada implements ResultadoLogin
{
    public function __construct(
        public int $minutosRestantes,
    ) {}
}
