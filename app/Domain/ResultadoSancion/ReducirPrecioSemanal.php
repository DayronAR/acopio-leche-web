<?php

declare(strict_types=1);

namespace App\Domain\ResultadoSancion;

/** RN-10: adulteración <5%, primera vez. La entrega se acepta. */
final readonly class ReducirPrecioSemanal implements ResultadoSancion
{
    public function __construct(
        public string $proveedorId,
    ) {}
}
