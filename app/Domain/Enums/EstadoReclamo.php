<?php

declare(strict_types=1);

namespace App\Domain\Enums;

enum EstadoReclamo: string
{
    case PENDIENTE = 'PENDIENTE';
    case ACEPTADO = 'ACEPTADO';
    case RECHAZADO = 'RECHAZADO';

    public function etiqueta(): string
    {
        return match ($this) {
            self::PENDIENTE => 'Pendiente',
            self::ACEPTADO => 'Aceptado',
            self::RECHAZADO => 'Rechazado',
        };
    }
}
