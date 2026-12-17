<?php

declare(strict_types=1);

namespace App\Domain\ResultadoSancion;

/** RN-11: segunda detección de adulteración, cualquier porcentaje. Tiene prioridad sobre RN-10/RN-12. */
final readonly class RetirarYMultar implements ResultadoSancion
{
    public function __construct(
        public string $proveedorId,
        public float $montoMulta,
    ) {}
}
