<?php

declare(strict_types=1);

namespace App\Application\Usuarios;

use App\Domain\Usuario;

final readonly class ContrasenaRestablecida
{
    public function __construct(
        public Usuario $usuario,
        public string $contrasenaTemporal,
    ) {}
}
