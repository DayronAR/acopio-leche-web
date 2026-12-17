<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

/**
 * Bloquea DarDeBajaUbicacionProveedor cuando se intenta dar de baja la ubicación ACTUAL y quedan
 * 2 o más ubicaciones activas restantes: no hay forma no ambigua de elegir cuál pasa a ser la
 * nueva actual, así que se exige que el usuario la indique explícitamente.
 */
final class DebeElegirNuevaUbicacionActualException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Debes indicar cuál ubicación pasa a ser la actual antes de dar de baja esta.');
    }
}
