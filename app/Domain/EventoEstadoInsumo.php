<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Enums\TipoEventoInsumo;

/**
 * Registro de auditoría (Fase 6) de un cambio de estado de InsumoLacteo: quién dio de baja o
 * reactivó un insumo, y cuándo. Append-only — nunca se edita ni se borra un evento ya guardado,
 * a diferencia de InsumoLacteo::activo, que sí se sobrescribe en cada cambio de estado.
 *
 * $usuarioId es obligatorio y sin fallback: quien ejecuta DarDeBajaInsumo/ReactivarInsumo debe
 * venir siempre de Auth::id() de la sesión autenticada.
 */
final readonly class EventoEstadoInsumo
{
    public function __construct(
        public string $id,
        public string $insumoId,
        public TipoEventoInsumo $tipo,
        public string $usuarioId,
        public \DateTimeImmutable $fecha,
    ) {
        if (trim($this->usuarioId) === '') {
            throw new \InvalidArgumentException('El usuario de un evento de estado de insumo no puede estar vacío');
        }
    }
}
