<?php

declare(strict_types=1);

namespace Tests\Feature\Seeders;

use Database\Seeders\DemoOperacionSeeder;
use Database\Seeders\RecetaDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Los seeders de demostración (ver database/seeders/RecetaDemoSeeder.php y
 * DemoOperacionSeeder.php) ya no corren con `db:seed` por defecto, pero deben negarse a
 * sembrar nada si alguien los invoca a mano en producción por error.
 */
class DemoSeedersBloqueadosEnProduccionTest extends TestCase
{
    use RefreshDatabase;

    public function test_receta_demo_seeder_no_siembra_nada_en_produccion(): void
    {
        $this->app['env'] = 'production';

        // --force: en producción, `db:seed` pide confirmación interactiva sin importar el
        // seeder; lo que este test cubre es el guard propio del seeder, no ese prompt.
        $this->artisan('db:seed', ['--class' => RecetaDemoSeeder::class, '--force' => true])->run();

        $this->assertDatabaseCount('recetas', 0);
        $this->assertDatabaseCount('insumos_lacteos', 0);
    }

    public function test_demo_operacion_seeder_no_siembra_nada_en_produccion(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('db:seed', ['--class' => DemoOperacionSeeder::class, '--force' => true])->run();

        $this->assertDatabaseCount('entregas', 0);
        $this->assertDatabaseCount('proveedores', 0);
        $this->assertDatabaseCount('acopiadores', 0);
    }
}
