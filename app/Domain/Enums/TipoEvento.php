<?php

declare(strict_types=1);

namespace App\Domain\Enums;

/** Traducido desde TipoEvento.kt. */
enum TipoEvento: string
{
    case REUNION = 'REUNION';
    case CAPACITACION = 'CAPACITACION';

    public function etiqueta(): string
    {
        return match ($this) {
            self::REUNION => 'Reunión',
            self::CAPACITACION => 'Capacitación',
        };
    }
}
