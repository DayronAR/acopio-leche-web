<?php

declare(strict_types=1);

namespace App\Application\Usuarios;

use App\Domain\Usuario;

/**
 * La contraseña temporal solo existe en memoria durante esta respuesta: no se guarda en
 * ningún lado en texto plano. Es responsabilidad de quien reciba esto mostrarla una sola vez.
 */
final readonly class UsuarioCreado
{
    public function __construct(
        public Usuario $usuario,
        public string $contrasenaTemporal,
    ) {}
}
