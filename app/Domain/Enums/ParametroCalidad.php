<?php

declare(strict_types=1);

namespace App\Domain\Enums;

/**
 * Sin equivalente directo en Kotlin: allá es `EvaluadorCalidad.RangosPermitidos`, un objeto con
 * propiedades fijas (no una lista iterable), porque los rangos no eran configurables. Aquí se
 * necesita un conjunto cerrado iterable para la pantalla de configuración (Fase 3). Se excluye
 * ACIDEZ a propósito: el LactoScan real no la mide (ver MotivoRechazo), así que no tiene rango
 * que configurar.
 */
enum ParametroCalidad: string
{
    case DENSIDAD = 'DENSIDAD';
    case GRASA = 'GRASA';
    case PROTEINA = 'PROTEINA';
    case LACTOSA = 'LACTOSA';
    case TEMPERATURA = 'TEMPERATURA';
    case PH = 'PH';

    public function etiqueta(): string
    {
        return match ($this) {
            self::DENSIDAD => 'Densidad',
            self::GRASA => 'Grasa (%)',
            self::PROTEINA => 'Proteína (%)',
            self::LACTOSA => 'Lactosa (%)',
            self::TEMPERATURA => 'Temperatura (°C)',
            self::PH => 'pH',
        };
    }
}
