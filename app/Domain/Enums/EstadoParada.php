<?php

declare(strict_types=1);

namespace App\Domain\Enums;

/** Traducido desde EstadoParada.kt. */
enum EstadoParada: string
{
    case PENDIENTE = 'PENDIENTE';
    case VISITADO = 'VISITADO';
    case OMITIDO = 'OMITIDO';
}
