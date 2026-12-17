<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Infrastructure\Persistence\Eloquent\Proveedor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Serializa Proveedor al contrato JSON exacto que espera la app Compose Multiplatform
 * (Ktor client): snake_case, `calificacion` como string plano y `actualizado_en` en
 * ISO-8601 LOCAL sin zona horaria (sin "Z" ni offset), tal como lo consume el cliente móvil.
 *
 * @mixin Proveedor
 */
final class ProveedorResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'documento' => $this->documento,
            'telefono' => $this->telefono,
            'sector' => $this->sector,
            'entrega_directa_en_planta' => (bool) $this->entrega_directa_en_planta,
            'numero_vacas' => (int) $this->numero_vacas,
            'calificacion' => $this->calificacion->value,
            'activo' => (bool) $this->activo,
            'actualizado_en' => $this->updated_at?->format('Y-m-d\TH:i:s'),
            'eliminado' => $this->trashed(),
        ];
    }
}
