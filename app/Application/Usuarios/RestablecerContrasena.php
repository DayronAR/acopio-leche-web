<?php

declare(strict_types=1);

namespace App\Application\Usuarios;

use App\Domain\Exceptions\UsuarioNoEncontradoException;
use App\Domain\Repositories\UsuarioRepositorio;
use App\Domain\Services\GeneradorContrasena;
use App\Domain\Services\HasherDeContrasena;

/**
 * Genera una nueva contraseña temporal para una cuenta existente (RF-01). Nadie, ni el
 * administrador, puede leer la contraseña anterior: esto no la muestra, la reemplaza.
 */
final readonly class RestablecerContrasena
{
    public function __construct(
        private UsuarioRepositorio $usuarios,
        private HasherDeContrasena $hasher,
        private GeneradorContrasena $generadorContrasena,
    ) {}

    public function ejecutar(string $usuarioId): ContrasenaRestablecida
    {
        $usuario = $this->usuarios->buscarPorId($usuarioId);

        if ($usuario === null) {
            throw new UsuarioNoEncontradoException($usuarioId);
        }

        $contrasenaTemporal = $this->generadorContrasena->generar();
        $usuario = $usuario->conNuevaContrasena($this->hasher->hash($contrasenaTemporal));

        $this->usuarios->guardar($usuario);

        return new ContrasenaRestablecida($usuario, $contrasenaTemporal);
    }
}
