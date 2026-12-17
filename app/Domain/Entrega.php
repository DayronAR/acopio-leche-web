<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Enums\Turno;
use App\Domain\EstadoEntrega\EstadoEntrega;

/**
 * Entidad principal del dominio: registra el volumen de leche que un proveedor entrega en un
 * centro de acopio durante un turno determinado. Traducido desde `data class Entrega` de
 * Entrega.kt.
 *
 * `fecha` usa DateTimeImmutable como equivalente de kotlinx.datetime.LocalDate (solo importa
 * el día calendario, no la hora).
 *
 * cantidadPorongos y volumenPlantaLitros son EXTENSIÓN PROPUESTA — pendiente de validar con el
 * interesado. volumenPlantaLitros es el segundo volumen (medido al descargar en planta,
 * RF-21): nulo hasta que se registre; diferenciaLitros() es negativo cuando se perdieron
 * litros en el camino.
 */
final readonly class Entrega
{
    public function __construct(
        public string $id,
        public string $proveedorId,
        public ?string $acopiadorId,
        public string $centroAcopioId,
        public \DateTimeImmutable $fecha,
        public Turno $turno,
        public float $volumenLitros,
        public EstadoEntrega $estado,
        public int $cantidadPorongos,
        public ?float $volumenPlantaLitros = null,
    ) {}

    /** Nulo hasta que se registre el volumen de planta (RF-21). Negativo = se perdieron litros en el camino. */
    public function diferenciaLitros(): ?float
    {
        return $this->volumenPlantaLitros === null
            ? null
            : $this->volumenPlantaLitros - $this->volumenLitros;
    }

    /** Nueva instancia con el estado reemplazado (transición tras el análisis de calidad, Fase 4). */
    public function conEstado(EstadoEntrega $estado): self
    {
        return new self(
            id: $this->id,
            proveedorId: $this->proveedorId,
            acopiadorId: $this->acopiadorId,
            centroAcopioId: $this->centroAcopioId,
            fecha: $this->fecha,
            turno: $this->turno,
            volumenLitros: $this->volumenLitros,
            estado: $estado,
            cantidadPorongos: $this->cantidadPorongos,
            volumenPlantaLitros: $this->volumenPlantaLitros,
        );
    }
}
