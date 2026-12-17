<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Enums\CriterioAnalisis;
use App\Domain\Enums\OrigenDatoAnalisis;
use App\Domain\ResultadoAnalisis\ResultadoAnalisis;

/**
 * Traducido desde `data class AnalisisCalidad` de AnalisisCalidad.kt.
 *
 * `fecha` usa DateTimeImmutable como equivalente de kotlinx.datetime.LocalDateTime.
 * criterioSeleccion y firmaProductorPresente son EXTENSIÓN PROPUESTA — pendiente de validar
 * con el interesado.
 */
final readonly class AnalisisCalidad
{
    public function __construct(
        public string $id,
        public string $entregaId,
        public string $tecnicoId,
        public \DateTimeImmutable $fecha,
        public ResultadoAnalisis $resultado,
        public CriterioAnalisis $criterioSeleccion = CriterioAnalisis::ALEATORIO,
        public OrigenDatoAnalisis $origenDato = OrigenDatoAnalisis::INGRESO_MANUAL,
        public bool $firmaProductorPresente = true,
    ) {}
}
