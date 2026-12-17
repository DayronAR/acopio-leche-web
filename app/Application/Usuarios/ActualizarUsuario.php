<?php

declare(strict_types=1);

namespace App\Application\Usuarios;

use App\Domain\Enums\RolUsuario;
use App\Domain\Exceptions\NombreUsuarioYaExisteException;
use App\Domain\Exceptions\UsuarioNoEncontradoException;
use App\Domain\Repositories\UsuarioRepositorio;
use App\Domain\Usuario;

/**
 * Edita los datos de identidad y los vínculos de una cuenta existente (RF-01). No toca la
 * contraseña ni el contador de intentos fallidos: eso es trabajo de RestablecerContrasena y
 * de IniciarSesion respectivamente, y se conserva tal cual estaba.
 *
 * El vínculo que corresponde a cada rol lo decide este caso de uso, no la pantalla: al pasar
 * de ACOPIADOR a otro rol el acopiadorId se limpia, y lo mismo con proveedorId al salir de
 * PRODUCTOR. Así nunca queda una cuenta con un vínculo huérfano que su rol ya no justifica.
 */
final readonly class ActualizarUsuario
{
    public function __construct(
        private UsuarioRepositorio $usuarios,
    ) {}

    public function ejecutar(
        string $id,
        string $nombreUsuario,
        string $nombreCompleto,
        RolUsuario $rol,
        ?string $acopiadorId,
        ?string $proveedorId,
    ): Usuario {
        $actual = $this->usuarios->buscarPorId($id);

        if ($actual === null) {
            throw new UsuarioNoEncontradoException($id);
        }

        $ocupante = $this->usuarios->buscarPorNombreUsuario($nombreUsuario);

        if ($ocupante !== null && $ocupante->id !== $id) {
            throw new NombreUsuarioYaExisteException($nombreUsuario);
        }

        $actualizado = new Usuario(
            id: $actual->id,
            nombreUsuario: $nombreUsuario,
            contrasena: $actual->contrasena,
            rol: $rol,
            nombreCompleto: $nombreCompleto,
            acopiadorId: $rol === RolUsuario::ACOPIADOR ? $acopiadorId : null,
            proveedorId: $rol === RolUsuario::PRODUCTOR ? $proveedorId : null,
            intentosFallidos: $actual->intentosFallidos,
            ultimoIntentoFallidoEn: $actual->ultimoIntentoFallidoEn,
        );

        $this->usuarios->guardar($actualizado);

        return $actualizado;
    }
}
