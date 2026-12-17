<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Enums\RolUsuario;
use App\Domain\Repositories\UsuarioRepositorio;
use App\Domain\Services\HasherDeContrasena;
use App\Domain\Usuario;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * SOLO PARA DESARROLLO LOCAL. A diferencia de `usuarios:crear-admin`, aquí la contraseña es fija
 * ("admin") en vez de generada aleatoriamente — rompe deliberadamente RNF-02 para agilizar
 * pruebas manuales, así que se niega a correr fuera de entorno local. Es idempotente: si ya
 * existe el usuario "admin", solo le reinicia la contraseña.
 */
class CrearAdminPrueba extends Command
{
    protected $signature = 'usuarios:crear-admin-prueba';

    protected $description = '[SOLO LOCAL] Crea o reinicia el usuario admin/admin para pruebas manuales';

    public function handle(UsuarioRepositorio $usuarios, HasherDeContrasena $hasher): int
    {
        if (! app()->environment('local')) {
            $this->error('Este comando solo puede ejecutarse en entorno local (APP_ENV=local).');

            return self::FAILURE;
        }

        $existente = $usuarios->buscarPorNombreUsuario('admin');

        $usuario = new Usuario(
            id: $existente?->id ?? (string) Str::uuid(),
            nombreUsuario: 'admin',
            contrasena: $hasher->hash('admin'),
            rol: RolUsuario::ADMINISTRADOR,
            nombreCompleto: 'Administrador de prueba',
            acopiadorId: null,
            proveedorId: null,
        );

        $usuarios->guardar($usuario);

        $this->info('Usuario de prueba listo -> usuario: admin / contraseña: admin');

        return self::SUCCESS;
    }
}
