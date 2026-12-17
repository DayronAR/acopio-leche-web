<?php

declare(strict_types=1);

namespace App\Domain\ResultadoLogin;

use App\Domain\Usuario;

final readonly class Exitoso implements ResultadoLogin
{
    public function __construct(
        public Usuario $usuario,
    ) {}
}
