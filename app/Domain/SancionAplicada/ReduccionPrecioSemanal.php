<?php

declare(strict_types=1);

namespace App\Domain\SancionAplicada;

/**
 * RN-10: adulteración <5%, primera vez. semanaInicio es el jueves que inicia la semana
 * afectada ("TODA la semana"), no solo esa entrega.
 */
final readonly class ReduccionPrecioSemanal implements SancionAplicada
{
    public function __construct(
        public string $id,
        public string $proveedorId,
        public \DateTimeImmutable $fecha,
        public \DateTimeImmutable $semanaInicio,
    ) {}
}
