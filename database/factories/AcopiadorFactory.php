<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\ValueObjects\Sector;
use App\Domain\ValueObjects\Vehiculo;
use App\Infrastructure\Persistence\Eloquent\Acopiador;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Acopiador> */
class AcopiadorFactory extends Factory
{
    protected $model = Acopiador::class;

    public function definition(): array
    {
        return [
            'nombre' => fake()->name(),
            // El centro vive en la ficha, no en la cuenta de usuario.
            'centro_acopio_id' => CentroAcopio::factory(),
            'vehiculo' => Vehiculo::MOTOCARGA,
            'sectores_asignados' => [Sector::NORTE],
        ];
    }
}
