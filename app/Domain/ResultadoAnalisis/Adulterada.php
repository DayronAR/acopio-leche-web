<?php

declare(strict_types=1);

namespace App\Domain\ResultadoAnalisis;

/**
 * Traducido desde `data class Adulterada(indicio, porcentajeAgua)`. `porcentajeAgua` es
 * EXTENSIÓN PROPUESTA — pendiente de validar con el interesado (antes solo había texto libre
 * en `indicio`); el LactoScan real mide directamente el % de agua añadida, necesario para
 * compararlo contra el umbral de 5% de las reglas de sanción.
 */
final readonly class Adulterada implements ResultadoAnalisis
{
    public function __construct(
        public string $indicio,
        public float $porcentajeAgua,
    ) {}
}
