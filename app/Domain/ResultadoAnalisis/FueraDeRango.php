<?php

declare(strict_types=1);

namespace App\Domain\ResultadoAnalisis;

use App\Domain\Enums\MotivoRechazo;

/**
 * Traducido desde `data class FueraDeRango(motivo, valorMedido, rangoPermitido)`.
 * rangoPermitido era `ClosedRange<Double>` en Kotlin (tipo nativo del lenguaje); aquí se
 * aplana a dos floats (rangoMin, rangoMax) porque PHP no tiene un tipo Range nativo — mismo
 * tratamiento que Kotlin le da a otros conceptos sin tipo propio (ver Turno.kt).
 *
 * Rechazo automático si densidad, acidez o grasa están fuera de rango: sin aprobación humana.
 */
final readonly class FueraDeRango implements ResultadoAnalisis
{
    public function __construct(
        public MotivoRechazo $motivo,
        public float $valorMedido,
        public float $rangoMin,
        public float $rangoMax,
    ) {}
}
