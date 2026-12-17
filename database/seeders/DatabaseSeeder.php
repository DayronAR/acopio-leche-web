<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            CentroAcopioSeeder::class,
            RangoCalidadSeeder::class,
            SeriesComprobanteSeeder::class,
        ]);

        // Las cuentas de acceso no se seedean aquí: la primera se crea con
        // `php artisan usuarios:crear-admin` para que su contraseña temporal se muestre una
        // sola vez, igual que cualquier otra cuenta creada desde la pantalla de Usuarios.
    }
}
