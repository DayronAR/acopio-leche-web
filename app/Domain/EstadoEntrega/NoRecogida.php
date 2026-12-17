<?php

declare(strict_types=1);

namespace App\Domain\EstadoEntrega;

/**
 * El acopiador visitó al proveedor pero no había leche / sin producción. Distinto de
 * Rechazada: aquí no hubo análisis, simplemente no había leche que recoger. `motivo` es texto
 * libre (no MotivoRechazo) porque describe una ausencia de producto, no un resultado de
 * calidad. Traducido desde `data class NoRecogida(motivo: String)`.
 */
final readonly class NoRecogida implements EstadoEntrega
{
    public function __construct(
        public string $motivo,
    ) {}
}
