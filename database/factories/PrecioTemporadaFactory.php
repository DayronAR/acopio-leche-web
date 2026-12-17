<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Infrastructure\Persistence\Eloquent\PrecioTemporada;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PrecioTemporada> */
class PrecioTemporadaFactory extends Factory
{
    protected $model = PrecioTemporada::class;

    public function definition(): array
    {
        return [
            'nombre_temporada' => 'Precio de referencia '.fake()->unique()->numberBetween(1, 100000),
            'fecha_inicio' => now()->subMonth()->format('Y-m-d'),
            'fecha_fin' => now()->addMonth()->format('Y-m-d'),
            'precio_por_litro' => 1.70,
        ];
    }
}
