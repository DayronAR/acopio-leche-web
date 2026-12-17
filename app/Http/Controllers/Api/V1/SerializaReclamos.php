<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Infrastructure\Persistence\Eloquent\Reclamo;

/** Formato de un reclamo en el contrato (Fase 9), común a la bajada y a las respuestas de subida/resolución. */
trait SerializaReclamos
{
    /** @return array<string, mixed> */
    private function serializarReclamo(Reclamo $r): array
    {
        $decimal = fn (?float $v) => $v === null ? null : number_format($v, 2, '.', '');
        $fechaHora = fn (?\DateTimeInterface $v) => $v?->format('Y-m-d\TH:i:sP');

        return [
            'id' => $r->id,
            'proveedor_id' => $r->proveedor_id,
            'proveedor_nombre' => $r->proveedor?->nombre,
            'tipo' => $r->tipo->value,
            'entrega_id' => $r->entrega_id,
            'entrega_fecha' => $r->entrega?->fecha?->format('Y-m-d'),
            'liquidacion_id' => $r->liquidacion_id,
            'liquidacion_semana_inicio' => $r->liquidacion?->semana_inicio?->format('Y-m-d'),
            'litros_registrados' => $decimal($r->litros_registrados),
            'litros_reclamados' => $decimal($r->litros_reclamados),
            'justificacion' => $r->justificacion,
            'tiene_foto' => $r->foto_ruta !== null,
            'fecha' => $fechaHora($r->fecha),
            'estado' => $r->estado->value,
            'respuesta' => $r->respuesta,
            'resuelto_en' => $fechaHora($r->resuelto_en),
            'actualizado_en' => $fechaHora($r->updated_at),
        ];
    }
}
