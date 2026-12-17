<?php

declare(strict_types=1);

namespace App\Domain\EstadoEntrega;

/**
 * Traducido desde `data class EnTransitoAPlanta(transportistaId, horaSalida)`.
 * horaSalida usa DateTimeImmutable como equivalente de kotlinx.datetime.LocalDateTime.
 */
final readonly class EnTransitoAPlanta implements EstadoEntrega
{
    public function __construct(
        public string $transportistaId,
        public \DateTimeImmutable $horaSalida,
    ) {}
}
