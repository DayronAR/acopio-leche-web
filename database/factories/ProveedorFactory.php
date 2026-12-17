<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Enums\CalificacionProveedor;
use App\Domain\ValueObjects\Sector;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use App\Infrastructure\Persistence\Eloquent\UbicacionProveedor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Proveedor> */
class ProveedorFactory extends Factory
{
    protected $model = Proveedor::class;

    public function definition(): array
    {
        return [
            'nombre' => fake()->name(),
            'documento' => (string) fake()->unique()->numberBetween(10000000, 99999999),
            'telefono' => '7'.fake()->numerify('#######'),
            'sector' => Sector::NORTE,
            'entrega_directa_en_planta' => false,
            'numero_vacas' => fake()->numberBetween(1, 20),
            'calificacion' => CalificacionProveedor::A,
            'activo' => true,
        ];
    }

    /**
     * EXTENSIÓN PROPUESTA (Fase 3): todo proveedor nuevo requiere al menos una ubicación —
     * el factory crea una "actual" por defecto para no obligar a cada test a armarla a mano.
     * Los tests que necesitan un proveedor SIN ubicación usan el estado `sinUbicacion()`.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Proveedor $proveedor) {
            if (UbicacionProveedor::where('proveedor_id', $proveedor->id)->exists()) {
                return;
            }

            UbicacionProveedor::create([
                'id' => (string) Str::uuid(),
                'proveedor_id' => $proveedor->id,
                'nombre' => 'Ubicación principal',
                'latitud' => fake()->latitude(-15.9, -15.6),
                'longitud' => fake()->longitude(-70.1, -69.7),
                'referencia' => null,
                'actual' => true,
                'activa' => true,
            ]);
        });
    }

    public function sinUbicacion(): static
    {
        return $this->afterCreating(function (Proveedor $proveedor) {
            UbicacionProveedor::where('proveedor_id', $proveedor->id)->delete();
        });
    }
}
