<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Una línea de la tabla de ingredientes de una Receta: qué insumo lleva y cuánto (en la unidad
 * de medida del propio insumo — no se repite aquí para no poder desincronizarse).
 */
final readonly class IngredienteReceta
{
    public function __construct(
        public string $id,
        public string $insumoId,
        public float $cantidad,
    ) {
        if ($this->cantidad <= 0) {
            throw new \InvalidArgumentException('La cantidad de un ingrediente de receta debe ser mayor a cero');
        }
    }
}
