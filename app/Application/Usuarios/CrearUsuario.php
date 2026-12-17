<?php

declare(strict_types=1);

namespace App\Application\Usuarios;

use App\Domain\Enums\RolUsuario;
use App\Domain\Exceptions\NombreUsuarioYaExisteException;
use App\Domain\Repositories\UsuarioRepositorio;
use App\Domain\Services\GeneradorContrasena;
use App\Domain\Services\HasherDeContrasena;
use App\Domain\Usuario;
use Illuminate\Support\Str;

/**
 * Crea la cuenta de acceso de un proveedor, acopiador o cualquier otro rol (RF-01). La
 * contraseña inicial se genera aquí — nunca la elige la persona ni queda a la vista del
 * administrador más que en el resultado de esta llamada.
 */
final readonly class CrearUsuario
{
    public function __construct(
        private UsuarioRepositorio $usuarios,
        private HasherDeContrasena $hasher,
        private GeneradorContrasena $generadorContrasena,
    ) {}

    public function ejecutar(
        string $nombreUsuario,
        string $nombreCompleto,
        RolUsuario $rol,
        ?string $acopiadorId,
        ?string $proveedorId,
    ): UsuarioCreado {
        if ($this->usuarios->existeNombreUsuario($nombreUsuario)) {
            throw new NombreUsuarioYaExisteException($nombreUsuario);
        }

        $contrasenaTemporal = $this->generadorContrasena->generar();

        $usuario = new Usuario(
            id: (string) Str::uuid(),
            nombreUsuario: $nombreUsuario,
            contrasena: $this->hasher->hash($contrasenaTemporal),
            rol: $rol,
            nombreCompleto: $nombreCompleto,
            acopiadorId: $acopiadorId,
            proveedorId: $proveedorId,
        );

        $this->usuarios->guardar($usuario);

        return new UsuarioCreado($usuario, $contrasenaTemporal);
    }
}
