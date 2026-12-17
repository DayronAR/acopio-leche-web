<?php

declare(strict_types=1);

namespace App\Domain\Enums;

/**
 * Traducido desde MotivoRechazo.kt.
 *
 * ACIDEZ_FUERA_DE_RANGO es de la Parte A confirmada y se conserva tal cual, pero en la
 * práctica el LactoScan real de campo (confirmado en reunión del 30/08/2026 en el proyecto
 * móvil) no mide acidez, así que este motivo hoy es inalcanzable desde el flujo real de
 * análisis. Se mantiene por fidelidad con la Matriz de Requerimientos.
 *
 * Los siguientes 4 valores sí se usan en el LactoScan real y son EXTENSIÓN PROPUESTA —
 * pendiente de validar con el interesado, no confirmados en la Matriz de Requerimientos:
 * PROTEINA_FUERA_DE_RANGO, LACTOSA_FUERA_DE_RANGO, TEMPERATURA_FUERA_DE_RANGO,
 * PH_FUERA_DE_RANGO.
 */
enum MotivoRechazo: string
{
    case DENSIDAD_FUERA_DE_RANGO = 'DENSIDAD_FUERA_DE_RANGO';
    case ACIDEZ_FUERA_DE_RANGO = 'ACIDEZ_FUERA_DE_RANGO';
    case GRASA_FUERA_DE_RANGO = 'GRASA_FUERA_DE_RANGO';
    case ADULTERACION_DETECTADA = 'ADULTERACION_DETECTADA';

    // EXTENSIÓN PROPUESTA — pendiente de validar con el interesado
    case PROTEINA_FUERA_DE_RANGO = 'PROTEINA_FUERA_DE_RANGO';
    case LACTOSA_FUERA_DE_RANGO = 'LACTOSA_FUERA_DE_RANGO';
    case TEMPERATURA_FUERA_DE_RANGO = 'TEMPERATURA_FUERA_DE_RANGO';
    case PH_FUERA_DE_RANGO = 'PH_FUERA_DE_RANGO';
}
