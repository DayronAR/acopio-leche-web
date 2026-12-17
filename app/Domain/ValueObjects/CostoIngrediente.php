<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

/** Una fila de la tabla de costos de la ficha técnica de una Receta. */
final readonly class CostoIngrediente
{
    public function __construct(
        public string $insumoId,
        public string $nombreInsumo,
        public float $cantidad,
        public float $costoUnitario,
        public float $costoTotal,
        /** Porcentaje (0-100) que este ingrediente representa sobre el costo total de la receta. */
        public float $porcentaje,
    ) {}
}
