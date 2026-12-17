<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

/** Bloquea RegistrarAjusteInventario cuando el ajuste dejaría el stock del insumo en negativo. */
final class AjusteDejariaStockNegativoException extends \DomainException
{
    public function __construct(string $nombreInsumo, float $cantidadDisponible, float $cantidadAjuste)
    {
        parent::__construct(
            "No se puede ajustar «{$nombreInsumo}»: hay {$cantidadDisponible} y el ajuste de {$cantidadAjuste} dejaría el stock en negativo."
        );
    }
}
