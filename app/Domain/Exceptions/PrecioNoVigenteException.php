<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

/**
 * "Si una entrega cae en una fecha sin precio vigente, debe fallar de forma visible. No asumas
 * un precio por defecto ni falles en silencio" — regla confirmada explícitamente para este
 * proyecto, no inferida de la app móvil.
 */
final class PrecioNoVigenteException extends \DomainException
{
    public function __construct(\DateTimeImmutable $fecha)
    {
        parent::__construct('No hay un precio de temporada vigente para la fecha '.$fecha->format('d/m/Y').'. Registra un precio de temporada que cubra esa fecha antes de continuar.');
    }
}
