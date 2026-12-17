<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

/**
 * Bloquea GuardarRutaAcopio cuando el acopiador elegido ya tiene OTRA ruta EN_CURSO — regla
 * confirmada por el usuario: un acopiador solo puede tener una ruta vigente a la vez; al
 * cerrarla (FINALIZADA) queda libre para una ruta nueva, mismo criterio que
 * ProveedorYaEnOtraRutaVigenteException.
 */
final class AcopiadorYaEnOtraRutaVigenteException extends \DomainException
{
    public function __construct(public readonly string $nombreRuta)
    {
        parent::__construct("Este acopiador ya tiene la ruta «{$nombreRuta}» ese día.");
    }
}
