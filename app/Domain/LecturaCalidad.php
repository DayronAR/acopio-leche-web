<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Dato crudo capturado del LactoScan en campo, antes de clasificar. Equivalente a
 * LecturaLactoescan.kt — entrada de EvaluadorCalidad::evaluar().
 */
final readonly class LecturaCalidad
{
    public function __construct(
        public ?float $densidad = null,
        public ?float $grasa = null,
        public ?float $proteina = null,
        public ?float $lactosa = null,
        public ?float $temperatura = null,
        public ?float $ph = null,
        public ?float $porcentajeAguaAnadida = null,
    ) {}
}
