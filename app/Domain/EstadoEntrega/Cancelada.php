<?php

declare(strict_types=1);

namespace App\Domain\EstadoEntrega;

/**
 * Traducido desde `data class Cancelada(motivo, canceladaPor, fechaHora)`.
 * canceladaPor es el id del usuario autenticado de la sesión (trazabilidad/auditoría).
 *
 * Regla antifraude (aplicada en el caso de uso, no aquí): solo se puede cancelar una Entrega en
 * estado Pendiente y sin AnalisisCalidad registrado. Nunca si ya fue analizada, está en
 * tránsito o liquidada.
 */
final readonly class Cancelada implements EstadoEntrega
{
    public function __construct(
        public string $motivo,
        public string $canceladaPor,
        public \DateTimeImmutable $fechaHora,
    ) {}
}
