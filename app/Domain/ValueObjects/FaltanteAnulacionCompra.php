<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): una fila del detalle de
 * StockInsumoInsuficienteParaAnularCompraException — qué insumo ya consumió parte del stock que
 * esta compra aportó, cuánto aportó y cuánto queda.
 */
final readonly class FaltanteAnulacionCompra
{
    public function __construct(
        public string $insumoId,
        public string $nombreInsumo,
        public float $cantidadAportada,
        public float $cantidadDisponible,
    ) {}

    public function cantidadFaltante(): float
    {
        return $this->cantidadAportada - $this->cantidadDisponible;
    }
}
