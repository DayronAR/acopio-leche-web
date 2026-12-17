<?php

declare(strict_types=1);

namespace App\Domain\SancionAplicada;

/** montoMulta es 0.0 cuando es RN-12 (retiro inmediato, "sin sanción progresiva" = sin multa). */
final readonly class RetiroPorAdulteracion implements SancionAplicada
{
    public function __construct(
        public string $id,
        public string $proveedorId,
        public \DateTimeImmutable $fecha,
        public float $montoMulta,
    ) {}
}
