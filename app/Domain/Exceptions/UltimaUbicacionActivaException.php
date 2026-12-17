<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

/** Bloquea DarDeBajaUbicacionProveedor cuando es la única ubicación activa que le queda al proveedor. */
final class UltimaUbicacionActivaException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('No se puede dar de baja la última ubicación activa del proveedor.');
    }
}
