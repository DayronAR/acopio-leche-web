<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Enums\TipoCentroAcopio;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Los 3 centros de sector (Huata Centro, Coyme, Pallalla) y la planta principal son datos
 * confirmados del encargo, no inventados. capacidad_litros_dia / capacidad_tanque_litros son
 * valores de ejemplo razonables — pendientes de que el administrador los ajuste a los reales.
 */
class CentroAcopioSeeder extends Seeder
{
    public function run(): void
    {
        $centros = [
            ['nombre' => 'Huata Centro', 'tipo_centro' => TipoCentroAcopio::CENTRO_SECTOR, 'capacidad_litros_dia' => 1500, 'capacidad_tanque_litros' => 2000],
            ['nombre' => 'Coyme', 'tipo_centro' => TipoCentroAcopio::CENTRO_SECTOR, 'capacidad_litros_dia' => 1000, 'capacidad_tanque_litros' => 1500],
            ['nombre' => 'Pallalla', 'tipo_centro' => TipoCentroAcopio::CENTRO_SECTOR, 'capacidad_litros_dia' => 1000, 'capacidad_tanque_litros' => 1500],
            ['nombre' => 'Planta Principal', 'tipo_centro' => TipoCentroAcopio::PLANTA_PRINCIPAL, 'capacidad_litros_dia' => 10000, 'capacidad_tanque_litros' => 15000],
        ];

        foreach ($centros as $centro) {
            CentroAcopio::firstOrCreate(
                ['nombre' => $centro['nombre']],
                [
                    'id' => (string) Str::uuid(),
                    'ubicacion' => 'Distrito de Huata, Puno',
                    'capacidad_litros_dia' => $centro['capacidad_litros_dia'],
                    'activo' => true,
                    'capacidad_tanque_litros' => $centro['capacidad_tanque_litros'],
                    'tipo_centro' => $centro['tipo_centro'],
                ],
            );
        }
    }
}
