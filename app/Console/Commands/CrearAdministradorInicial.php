<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Application\Usuarios\CrearUsuario;
use App\Domain\Enums\RolUsuario;
use App\Domain\Exceptions\NombreUsuarioYaExisteException;
use Illuminate\Console\Command;

/**
 * Bootstrap: sin esto, nadie podría crear la primera cuenta desde la propia web (la pantalla
 * de Usuarios ya requiere estar autenticado como ADMINISTRADOR). Usa el mismo caso de uso que
 * la pantalla de creación de usuarios, no lógica propia.
 */
class CrearAdministradorInicial extends Command
{
    protected $signature = 'usuarios:crear-admin {nombreUsuario} {nombreCompleto}';

    protected $description = 'Crea la primera cuenta ADMINISTRADOR y muestra su contraseña temporal (solo una vez)';

    public function handle(CrearUsuario $casoDeUso): int
    {
        try {
            $resultado = $casoDeUso->ejecutar(
                nombreUsuario: $this->argument('nombreUsuario'),
                nombreCompleto: $this->argument('nombreCompleto'),
                rol: RolUsuario::ADMINISTRADOR,
                acopiadorId: null,
                proveedorId: null,
            );
        } catch (NombreUsuarioYaExisteException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->newLine();
        $this->info('Cuenta creada. Anota esta contraseña ahora — no se puede volver a mostrar:');
        $this->newLine();
        $this->line("  Usuario:    {$resultado->usuario->nombreUsuario}");
        $this->line("  Contraseña: {$resultado->contrasenaTemporal}");
        $this->newLine();

        return self::SUCCESS;
    }
}
