<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

/** CambiarContrasena: la actual no coincide o la nueva no cumple las reglas. `campo` dice cuál. */
final class CambioContrasenaInvalidoException extends \DomainException
{
    public function __construct(
        public readonly string $campo,
        string $mensaje,
    ) {
        parent::__construct($mensaje);
    }
}
