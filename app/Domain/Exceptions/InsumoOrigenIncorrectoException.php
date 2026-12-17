<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

use App\Domain\Enums\OrigenIngresoInsumo;

/**
 * Bloquea RegistrarCompra (insumo de origen ACOPIO) y RegistrarIngresoDesdeAcopio (insumo de
 * origen COMPRA) — cada insumo solo entra por el camino que le corresponde según
 * InsumoLacteo::origenIngreso, fijado al crearlo.
 */
final class InsumoOrigenIncorrectoException extends \DomainException
{
    public function __construct(string $nombreInsumo, OrigenIngresoInsumo $origenReal, OrigenIngresoInsumo $origenEsperado)
    {
        parent::__construct(
            "«{$nombreInsumo}» es de origen {$origenReal->etiqueta()}, no se puede registrar por esta vía (se esperaba origen {$origenEsperado->etiqueta()})."
        );
    }
}
