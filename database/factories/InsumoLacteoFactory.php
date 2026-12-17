<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Enums\UnidadMedida;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<InsumoLacteo> */
class InsumoLacteoFactory extends Factory
{
    protected $model = InsumoLacteo::class;

    public function definition(): array
    {
        return [
            'nombre_insumo' => fake()->unique()->words(2, true),
            'cantidad_disponible' => 100.0,
            'unidad_medida' => UnidadMedida::LITRO,
            'precio_por_unidad' => 3.5,
            'stock_minimo' => 10.0,
            'activo' => true,
            'fecha_ingreso' => now(),
        ];
    }
}
