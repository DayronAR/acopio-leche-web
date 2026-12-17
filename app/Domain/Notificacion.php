<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Enums\TipoNotificacion;

/**
 * Traducido desde `data class Notificacion` de Notificacion.kt.
 * `leida` es EXTENSIÓN PROPUESTA — pendiente de validar con el interesado (bandeja de
 * notificaciones: distinguir leídas de no leídas).
 */
final readonly class Notificacion
{
    public function __construct(
        public string $id,
        public string $destinatarioId,
        public TipoNotificacion $tipo,
        public string $mensaje,
        public \DateTimeImmutable $fechaEnvio,
        public bool $sonidoDistintivo = true,
        public bool $leida = false,
    ) {}
}
