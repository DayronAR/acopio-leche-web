<?php

declare(strict_types=1);

namespace App\Domain\Enums;

/** Traducido desde EstadoRuta.kt. */
enum EstadoRuta: string
{
    case EN_CURSO = 'EN_CURSO';
    case FINALIZADA = 'FINALIZADA';

    public function etiqueta(): string
    {
        return match ($this) {
            self::EN_CURSO => 'En curso',
            self::FINALIZADA => 'Finalizada',
        };
    }
}
