<?php

declare(strict_types=1);

namespace App\Domain\ResultadoSancion;

/** RN-12: adulteración >=5%, primera vez. Sin multa ("sin sanción progresiva"). */
final readonly class RetirarInmediato implements ResultadoSancion
{
    public function __construct(
        public string $proveedorId,
    ) {}
}
