<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

/** Bloquea vincular un ProductoVenta a una receta o insumo que está dado de baja. */
final class OrigenInactivoException extends \DomainException
{
    public function __construct(string $tipoOrigen, string $nombreOrigen)
    {
        parent::__construct("No se puede vincular: {$tipoOrigen} «{$nombreOrigen}» está dado de baja.");
    }
}
