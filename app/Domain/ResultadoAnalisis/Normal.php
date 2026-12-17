<?php

declare(strict_types=1);

namespace App\Domain\ResultadoAnalisis;

/**
 * Traducido desde `data class Normal(densidad, acidez, grasa, proteina, lactosa, temperatura,
 * ph)`. densidad/acidez/grasa son la Parte A confirmada. Los otros 4 (proteina, lactosa,
 * temperatura, ph) son EXTENSIÓN PROPUESTA — pendiente de validar con el interesado: el
 * LactoScan real de planta sí los mide.
 *
 * Nota heredada del móvil: `acidez` se conserva porque la Parte A la exige, pero el
 * dispositivo real no la reporta — se guarda en 0.0 y queda oculta en el formulario de
 * registro (ver docs/modelo-dominio.md del proyecto móvil, sección 3).
 */
final readonly class Normal implements ResultadoAnalisis
{
    public function __construct(
        public ?float $densidad,
        public float $acidez,
        public ?float $grasa,
        public ?float $proteina,
        public ?float $lactosa,
        public ?float $temperatura,
        public ?float $ph,
    ) {}
}
