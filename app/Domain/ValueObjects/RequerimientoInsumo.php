<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

use App\Domain\Enums\UnidadMedida;

/**
 * Una fila del consumo calculado de una producción ANTES de confirmarla: cuánto de este insumo
 * hace falta para los lotes pedidos y cuánto hay. A diferencia de FaltanteInsumo (que solo
 * existe para lo que no alcanza, dentro de StockInsuficienteException), esta lista incluye
 * TODOS los insumos de la receta — es la vista previa completa que pide la pantalla.
 */
final readonly class RequerimientoInsumo
{
    public function __construct(
        public string $insumoId,
        public string $nombreInsumo,
        public UnidadMedida $unidadMedida,
        public float $cantidadNecesaria,
        public float $cantidadDisponible,
    ) {}

    public function alcanza(): bool
    {
        return $this->cantidadDisponible >= $this->cantidadNecesaria;
    }

    public function cantidadFaltante(): float
    {
        return max(0.0, $this->cantidadNecesaria - $this->cantidadDisponible);
    }
}
