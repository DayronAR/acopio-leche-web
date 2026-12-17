<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Enums\ParametroCalidad;

/**
 * Rango permitido para un parámetro de calidad, usado por el rechazo automático (Fase 4).
 * Sin equivalente en Kotlin como entidad persistida — allá vive fijo en código
 * (EvaluadorCalidad.RangosPermitidos, marcado ahí mismo como "valores de ejemplo... pendientes
 * de confirmar con el interesado o el laboratorio de la planta"). Esta pantalla existe
 * precisamente para poder ajustarlos sin tocar código.
 */
final readonly class RangoCalidad
{
    public function __construct(
        public string $id,
        public ParametroCalidad $parametro,
        public float $rangoMin,
        public float $rangoMax,
        public ?string $actualizadoPor = null,
    ) {
        if ($this->rangoMin > $this->rangoMax) {
            throw new \InvalidArgumentException('El rango mínimo no puede ser mayor que el máximo');
        }
    }
}
