<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Una línea del consumo real de insumos de una ProduccionDerivado: qué insumo, cuánto se
 * descontó y a qué precio estaba ese insumo EN ESE MOMENTO (copia, no referencia viva — ver
 * decisión de alcance sobre costos históricos). Se conserva siempre, incluso si la producción
 * se anula: es la mitad de la trazabilidad que exige AnularProduccionDerivado.
 */
final readonly class ConsumoInsumoProduccion
{
    public function __construct(
        public string $id,
        public string $insumoId,
        public float $cantidadConsumida,
        public float $costoUnitarioAlMomento,
    ) {
        if ($this->cantidadConsumida <= 0) {
            throw new \InvalidArgumentException('La cantidad consumida de un insumo debe ser mayor a cero');
        }

        if ($this->costoUnitarioAlMomento <= 0) {
            throw new \InvalidArgumentException('El costo unitario al momento del consumo debe ser mayor a cero');
        }
    }

    public function costoTotal(): float
    {
        return $this->cantidadConsumida * $this->costoUnitarioAlMomento;
    }
}
