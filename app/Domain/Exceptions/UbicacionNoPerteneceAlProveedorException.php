<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

/** La ubicación elegida para una parada no existe, no es del proveedor indicado, o no está activa. */
final class UbicacionNoPerteneceAlProveedorException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('La ubicación elegida no pertenece a este proveedor o no está activa.');
    }
}
