<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * EXTENSIÓN PROPUESTA (Fase 3, pendiente de validar con el interesado): un proveedor rota de
 * zona según la temporada, así que puede tener varias ubicaciones registradas a lo largo del
 * tiempo. Entre las ubicaciones ACTIVAS de un proveedor, exactamente una es la ACTUAL (la que se
 * usa por defecto al agregarlo a una ruta nueva). Baja lógica: una ubicación usada en una ruta
 * nunca se borra, solo se desactiva (misma convención que el resto de la aplicación).
 */
final readonly class UbicacionProveedor
{
    public function __construct(
        public string $id,
        public string $proveedorId,
        public string $nombre,
        public float $latitud,
        public float $longitud,
        public ?string $referencia,
        public bool $actual,
        public bool $activa = true,
    ) {
        if (trim($this->nombre) === '') {
            throw new \InvalidArgumentException('El nombre de la ubicación no puede estar vacío');
        }

        if ($this->latitud < -90.0 || $this->latitud > 90.0) {
            throw new \InvalidArgumentException("Latitud fuera de rango: {$this->latitud}");
        }

        if ($this->longitud < -180.0 || $this->longitud > 180.0) {
            throw new \InvalidArgumentException("Longitud fuera de rango: {$this->longitud}");
        }
    }

    public function comoActual(): self
    {
        return new self(
            id: $this->id,
            proveedorId: $this->proveedorId,
            nombre: $this->nombre,
            latitud: $this->latitud,
            longitud: $this->longitud,
            referencia: $this->referencia,
            actual: true,
            activa: $this->activa,
        );
    }

    public function sinSerActual(): self
    {
        return new self(
            id: $this->id,
            proveedorId: $this->proveedorId,
            nombre: $this->nombre,
            latitud: $this->latitud,
            longitud: $this->longitud,
            referencia: $this->referencia,
            actual: false,
            activa: $this->activa,
        );
    }

    public function dadaDeBaja(): self
    {
        return new self(
            id: $this->id,
            proveedorId: $this->proveedorId,
            nombre: $this->nombre,
            latitud: $this->latitud,
            longitud: $this->longitud,
            referencia: $this->referencia,
            actual: false,
            activa: false,
        );
    }
}
