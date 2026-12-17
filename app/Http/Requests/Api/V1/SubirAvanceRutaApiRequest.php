<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Domain\Enums\EstadoParada;
use App\Domain\Enums\RolUsuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * Valida PUT /api/v1/sync/rutas/{id}/avance (docs/api-contrato.md, Fase 4). Que la ruta sea del
 * acopiador autenticado lo comprueba SyncSubidaController.
 */
final class SubirAvanceRutaApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->user()?->rol !== RolUsuario::ACOPIADOR) {
            abort(Response::HTTP_FORBIDDEN, 'Este endpoint solo está disponible para el rol ACOPIADOR.');
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['ruta_id' => $this->route('id')]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'ruta_id' => ['required', 'uuid'],
            'paradas' => ['present', 'array'],
            'paradas.*.proveedor_id' => ['required', 'uuid', 'distinct'],
            'paradas.*.estado_parada' => ['required', Rule::enum(EstadoParada::class)],
            'cierre' => ['nullable', 'array'],
            'cierre.volumen_descargado_litros' => ['required_with:cierre', 'numeric', 'min:0', 'max:99999999.99'],
            'cierre.fecha_hora_cierre' => ['required_with:cierre', 'date'],
        ];
    }
}
