<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

/** Mismo espíritu que TransicionEstadoPlanInvalidaException: dar de baja un insumo ya inactivo, o reactivar uno ya activo, no es un no-op silencioso. */
final class TransicionEstadoInsumoInvalidaException extends \DomainException
{
    public function __construct(string $nombreInsumo, bool $activoActual)
    {
        parent::__construct($activoActual
            ? "El insumo «{$nombreInsumo}» ya está activo."
            : "El insumo «{$nombreInsumo}» ya está dado de baja.");
    }
}
