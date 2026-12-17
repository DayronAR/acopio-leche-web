<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Enums\EstadoRuta;

/**
 * Modela la ruta asignada a un acopiador para una jornada específica, dentro del primer tramo
 * de acopio (proveedor -> centro de sector). Traducido desde `data class RutaAcopio` de
 * RutaAcopio.kt.
 */
final readonly class RutaAcopio
{
    /** @param list<ParadaRuta> $paradas */
    public function __construct(
        public string $id,
        public string $nombre,
        public string $acopiadorId,
        public string $centroSectorId,
        public \DateTimeImmutable $fecha,
        public array $paradas,
        public EstadoRuta $estado = EstadoRuta::EN_CURSO,
        public ?float $volumenDescargadoLitros = null,
        public ?\DateTimeImmutable $fechaHoraCierre = null,
    ) {}

    /**
     * Cierre de ruta (RF-25, RN-18): UNA sola descarga con el volumen total acumulado en el
     * centro de sector al terminar el recorrido.
     */
    public function conCierre(float $volumenDescargadoLitros, \DateTimeImmutable $fechaHoraCierre): self
    {
        return new self(
            id: $this->id,
            nombre: $this->nombre,
            acopiadorId: $this->acopiadorId,
            centroSectorId: $this->centroSectorId,
            fecha: $this->fecha,
            paradas: $this->paradas,
            estado: EstadoRuta::FINALIZADA,
            volumenDescargadoLitros: $volumenDescargadoLitros,
            fechaHoraCierre: $fechaHoraCierre,
        );
    }
}
