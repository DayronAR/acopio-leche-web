<?php

declare(strict_types=1);

namespace App\Domain\Enums;

/**
 * Discriminador de App\Domain\EventoEstadoInsumo. A diferencia de TipoMovimiento (jerarquía con
 * campos distintos por caso), Baja y Reactivacion tienen exactamente la misma forma, así que un
 * enum simple alcanza — no hace falta una jerarquía de clases.
 */
enum TipoEventoInsumo: string
{
    case BAJA = 'BAJA';
    case REACTIVACION = 'REACTIVACION';

    public function etiqueta(): string
    {
        return match ($this) {
            self::BAJA => 'Dado de baja',
            self::REACTIVACION => 'Reactivado',
        };
    }
}
