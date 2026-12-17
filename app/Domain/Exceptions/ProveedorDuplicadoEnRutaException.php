<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

/** Bloquea GuardarRutaAcopio cuando la misma ruta trae el mismo proveedor más de una vez. */
final class ProveedorDuplicadoEnRutaException extends \DomainException
{
    public function __construct(string $nombreProveedor)
    {
        parent::__construct("«{$nombreProveedor}» ya está en esta ruta — no puede repetirse.");
    }
}
