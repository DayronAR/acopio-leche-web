<?php

declare(strict_types=1);

namespace App\Domain;

/** Traducido desde `data class PagoEntrega` de PagoEntrega.kt. */
final readonly class PagoEntrega
{
    public function __construct(
        public string $id,
        public string $liquidacionId,
        public string $proveedorId,
        public float $monto,
        public \DateTimeImmutable $fechaHora,
        public string $encargadoId,
        public string $metodoPago = 'EFECTIVO',
        public string $notas = '',
    ) {}
}
