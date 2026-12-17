<?php

declare(strict_types=1);

namespace App\Domain\Enums;

/**
 * Criterio de selección para análisis de calidad en campo (RN-24). El análisis no es
 * obligatorio en el 100% de las entregas. Traducido desde CriterioAnalisis.kt.
 */
enum CriterioAnalisis: string
{
    case PROGRAMADO = 'PROGRAMADO';
    case ALEATORIO = 'ALEATORIO';
    case HISTORIAL_ALERTA = 'HISTORIAL_ALERTA';
    case MANUAL = 'MANUAL';
}
