<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

use App\Domain\Enums\UnidadMedida;

/**
 * Una fila del detalle de StockInsuficienteException: qué insumo falta, cuánto se necesita,
 * cuánto hay y cuánto falta — lo que la pantalla de registrar producción muestra para bloquear
 * con el enlace directo a "registrar ingreso" de ese insumo puntual.
 */
final readonly class FaltanteInsumo
{
    public function __construct(
        public string $insumoId,
        public string $nombreInsumo,
        public UnidadMedida $unidadMedida,
        public float $cantidadNecesaria,
        public float $cantidadDisponible,
    ) {}

    public function cantidadFaltante(): float
    {
        return $this->cantidadNecesaria - $this->cantidadDisponible;
    }
}
