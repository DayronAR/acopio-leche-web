<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

/**
 * Bloquea GuardarRutaAcopio cuando se intenta cambiar el acopiador de una ruta que ya tiene
 * paradas visitadas u omitidas — regla confirmada por el usuario: lo que ya se recogió es del
 * acopiador original; para los proveedores que faltan se crea otra ruta.
 */
final class AcopiadorNoSePuedeCambiarEnRutaIniciadaException extends \DomainException
{
    public function __construct(string $nombreRuta)
    {
        parent::__construct("La ruta «{$nombreRuta}» ya tiene paradas recogidas: no se puede cambiar el acopiador. Crea otra ruta con los proveedores que faltan.");
    }
}
