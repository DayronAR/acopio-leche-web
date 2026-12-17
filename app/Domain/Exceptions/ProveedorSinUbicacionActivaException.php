<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

/** Bloquea agregar un proveedor sin ninguna ubicación activa a una ruta. */
final class ProveedorSinUbicacionActivaException extends \DomainException
{
    public function __construct(string $nombreProveedor)
    {
        parent::__construct("{$nombreProveedor} no tiene ninguna ubicación registrada y no se puede agregar a una ruta.");
    }
}
