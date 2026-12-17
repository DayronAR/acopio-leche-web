<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

/** Bloquea MoverProveedorEntreRutas cuando el proveedor indicado no está realmente en la ruta origen. */
final class ProveedorNoEstaEnLaRutaException extends \DomainException
{
    public function __construct(string $nombreProveedor, string $nombreRuta)
    {
        parent::__construct("«{$nombreProveedor}» no está en la ruta «{$nombreRuta}».");
    }
}
