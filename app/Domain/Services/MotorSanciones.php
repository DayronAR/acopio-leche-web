<?php

declare(strict_types=1);

namespace App\Domain\Services;

use App\Domain\ResultadoSancion\ReducirPrecioSemanal;
use App\Domain\ResultadoSancion\ResultadoSancion;
use App\Domain\ResultadoSancion\RetirarInmediato;
use App\Domain\ResultadoSancion\RetirarYMultar;

/**
 * Decide la sanción escalonada por adulteración (RF-19), según RN-10/RN-11/RN-12 confirmadas.
 * Traducido tal cual desde MotorSanciones.kt. El orden de evaluación importa: "segunda vez"
 * (RN-11) tiene prioridad sobre el porcentaje — se aplica sin importar si esta detección es
 * menor o mayor al 5%.
 */
final class MotorSanciones
{
    public const float UMBRAL_ADULTERACION_GRAVE_PORCENTAJE = 5.0;

    public const float MULTA_SEGUNDA_ADULTERACION = 5000.0;

    public function evaluarAdulteracion(
        string $proveedorId,
        float $porcentajeAgua,
        int $numeroAdulteracionesPrevias,
    ): ResultadoSancion {
        if ($numeroAdulteracionesPrevias >= 1) {
            return new RetirarYMultar($proveedorId, self::MULTA_SEGUNDA_ADULTERACION);
        }

        if ($porcentajeAgua >= self::UMBRAL_ADULTERACION_GRAVE_PORCENTAJE) {
            return new RetirarInmediato($proveedorId);
        }

        return new ReducirPrecioSemanal($proveedorId);
    }
}
