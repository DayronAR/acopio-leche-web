<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Enums\ParametroCalidad;
use App\Infrastructure\Persistence\Eloquent\RangoCalidad;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Valores iniciales tomados tal cual de EvaluadorCalidad.RangosPermitidos en la app móvil,
 * donde el propio código los marca como "valores de ejemplo... pendientes de confirmar con el
 * interesado o el laboratorio de la planta". Se seedean aquí exactamente iguales, no inventados,
 * y quedan editables desde la pantalla de Calidad.
 */
class RangoCalidadSeeder extends Seeder
{
    public function run(): void
    {
        $rangos = [
            ParametroCalidad::DENSIDAD->value => [1.028, 1.034],
            ParametroCalidad::GRASA->value => [3.0, 6.0],
            ParametroCalidad::PROTEINA->value => [2.9, 3.8],
            ParametroCalidad::LACTOSA->value => [4.0, 5.0],
            ParametroCalidad::TEMPERATURA->value => [0.0, 10.0],
            ParametroCalidad::PH->value => [6.6, 6.8],
        ];

        foreach ($rangos as $parametro => [$min, $max]) {
            RangoCalidad::firstOrCreate(
                ['parametro' => $parametro],
                ['id' => (string) Str::uuid(), 'rango_min' => $min, 'rango_max' => $max],
            );
        }
    }
}
