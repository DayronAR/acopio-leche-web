<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

/** Bloquea RegistrarProduccionDerivado cuando la misma producción trae la misma receta más de una vez. */
final class RecetaDuplicadaEnProduccionException extends \DomainException
{
    public function __construct(string $nombreReceta)
    {
        parent::__construct("«{$nombreReceta}» ya está en esta producción — no puede repetirse.");
    }
}
