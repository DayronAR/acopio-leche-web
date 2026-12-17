<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Enums\TipoEvento;

/**
 * Traducido desde `data class Reunion` de Reunion.kt.
 *
 * horaInicioMinutos / horaFinMinutos: minutos desde medianoche (0..1439), para no acoplar el
 * dominio a un tipo de hora con zona horaria cuando solo se necesita comparar duración dentro
 * del mismo día (misma decisión técnica que en Kotlin).
 * `lugar` es EXTENSIÓN PROPUESTA — pendiente de validar con el interesado.
 */
final readonly class Reunion
{
    public function __construct(
        public string $id,
        public TipoEvento $tipo,
        public string $tema,
        public \DateTimeImmutable $fecha,
        public int $horaInicioMinutos,
        public int $horaFinMinutos,
        public string $lugar,
    ) {}
}
