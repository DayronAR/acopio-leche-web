<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Enums\TipoCentroAcopio;

/**
 * Traducido desde `data class CentroAcopio` de CentroAcopio.kt.
 *
 * Los tres centros de sector son Huata Centro, Coyme y Pallalla (tipoCentro = CENTRO_SECTOR).
 * La planta principal es el destino final del segundo tramo de acopio (tipoCentro =
 * PLANTA_PRINCIPAL). Esos nombres son datos semilla, no un enum: `nombre` sigue siendo texto
 * libre en el dominio, igual que en Kotlin.
 */
final readonly class CentroAcopio
{
    public function __construct(
        public string $id,
        public string $nombre,
        public string $ubicacion,
        public float $capacidadLitrosDia,
        public bool $activo,
        public float $capacidadTanqueLitros,
        public TipoCentroAcopio $tipoCentro = TipoCentroAcopio::CENTRO_SECTOR,
        public ?float $latitud = null,
        public ?float $longitud = null,
    ) {
        if ($this->latitud !== null && ($this->latitud < -90.0 || $this->latitud > 90.0)) {
            throw new \InvalidArgumentException("Latitud fuera de rango: {$this->latitud}");
        }

        if ($this->longitud !== null && ($this->longitud < -180.0 || $this->longitud > 180.0)) {
            throw new \InvalidArgumentException("Longitud fuera de rango: {$this->longitud}");
        }
    }
}
