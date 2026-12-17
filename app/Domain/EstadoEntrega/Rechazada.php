<?php

declare(strict_types=1);

namespace App\Domain\EstadoEntrega;

use App\Domain\Enums\MotivoRechazo;

/**
 * Leche entregada por el proveedor pero rechazada en el análisis de calidad.
 * Distinto de NoRecogida: aquí sí hubo análisis y salió mal. Rechazo automático, sin
 * aprobación humana. Traducido desde `data class Rechazada(motivo: MotivoRechazo)`.
 */
final readonly class Rechazada implements EstadoEntrega
{
    public function __construct(
        public MotivoRechazo $motivo,
    ) {}
}
