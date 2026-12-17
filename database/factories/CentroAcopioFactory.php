<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Enums\TipoCentroAcopio;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CentroAcopio> */
class CentroAcopioFactory extends Factory
{
    protected $model = CentroAcopio::class;

    public function definition(): array
    {
        return [
            'nombre' => 'Centro '.fake()->unique()->city(),
            'ubicacion' => fake()->streetAddress(),
            'capacidad_litros_dia' => 1500,
            'activo' => true,
            'capacidad_tanque_litros' => 2000,
            'tipo_centro' => TipoCentroAcopio::CENTRO_SECTOR,
        ];
    }

    public function plantaPrincipal(): static
    {
        return $this->state(['tipo_centro' => TipoCentroAcopio::PLANTA_PRINCIPAL]);
    }
}
