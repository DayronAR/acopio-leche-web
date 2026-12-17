<?php

declare(strict_types=1);

namespace App\Domain\Enums;

/**
 * El acopio tiene dos tramos: proveedor -> centro de sector -> planta principal.
 * Traducido desde TipoCentroAcopio.kt.
 */
enum TipoCentroAcopio: string
{
    case CENTRO_SECTOR = 'CENTRO_SECTOR';
    case PLANTA_PRINCIPAL = 'PLANTA_PRINCIPAL';

    public function etiqueta(): string
    {
        return match ($this) {
            self::CENTRO_SECTOR => 'Centro de sector',
            self::PLANTA_PRINCIPAL => 'Planta principal',
        };
    }
}
