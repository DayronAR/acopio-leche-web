<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

/**
 * Un reclamo que no se puede registrar o resolver (entrega ajena, ya resuelto, falta un dato).
 * `campo` es el campo del formulario/API al que se le muestra el mensaje.
 */
final class ReclamoInvalidoException extends \DomainException
{
    public function __construct(
        public readonly string $campo,
        string $mensaje,
    ) {
        parent::__construct($mensaje);
    }
}
