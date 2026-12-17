<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\ValueObjects\Sector;
use App\Domain\ValueObjects\Vehiculo;

/**
 * Traducido desde `data class Acopiador` de Acopiador.kt.
 *
 * El centro de acopio al que reporta el acopiador vive aquí y no en su cuenta de usuario: la
 * ficha es la que hace el trabajo de campo (ruta, vehículo, sectores), la cuenta solo da acceso.
 */
final readonly class Acopiador
{
    /** @param list<string> $sectoresAsignados */
    public function __construct(
        public string $id,
        public string $nombre,
        public string $centroAcopioId,
        public string $vehiculo,
        public array $sectoresAsignados,
        public ?float $puntoPartidaLatitud = null,
        public ?float $puntoPartidaLongitud = null,
    ) {
        if (trim($this->nombre) === '') {
            throw new \InvalidArgumentException('El nombre del acopiador no puede estar vacío');
        }

        if (trim($this->centroAcopioId) === '') {
            throw new \InvalidArgumentException('El acopiador debe tener un centro de acopio asignado');
        }

        if (! Vehiculo::esValido($this->vehiculo)) {
            throw new \InvalidArgumentException("Vehículo inválido: {$this->vehiculo}");
        }

        foreach ($this->sectoresAsignados as $sector) {
            if (! Sector::esValido($sector)) {
                throw new \InvalidArgumentException("Sector inválido: {$sector}");
            }
        }

        if ($this->puntoPartidaLatitud !== null && ($this->puntoPartidaLatitud < -90.0 || $this->puntoPartidaLatitud > 90.0)) {
            throw new \InvalidArgumentException("Latitud fuera de rango: {$this->puntoPartidaLatitud}");
        }

        if ($this->puntoPartidaLongitud !== null && ($this->puntoPartidaLongitud < -180.0 || $this->puntoPartidaLongitud > 180.0)) {
            throw new \InvalidArgumentException("Longitud fuera de rango: {$this->puntoPartidaLongitud}");
        }
    }
}
