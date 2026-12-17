<?php

declare(strict_types=1);

namespace Tests\Feature\Usuarios;

use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * `usuarios:crear-admin-prueba` crea admin/admin con contraseña fija (RNF-02 roto a propósito
 * para pruebas manuales locales) — nunca debe poder correr fuera de entorno local.
 */
class CrearAdminPruebaTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_se_ejecuta_en_produccion(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('usuarios:crear-admin-prueba')
            ->expectsOutputToContain('Este comando solo puede ejecutarse en entorno local')
            ->assertExitCode(Command::FAILURE);

        $this->assertDatabaseCount('users', 0);
    }
}
