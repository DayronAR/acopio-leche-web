<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Domain\Enums\MotivoRechazo;
use App\Domain\Enums\RolUsuario;
use App\Domain\Enums\Turno;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * Valida PUT /api/v1/sync/entregas/{id} (docs/api-contrato.md, Fase 4). Solo forma y catálogos:
 * que la entrega sea del acopiador autenticado y que el proveedor pertenezca a una ruta suya lo
 * comprueba SyncSubidaController, porque depende de quién hace la petición.
 */
final class SubirEntregaApiRequest extends FormRequest
{
    /** Estados que la app puede reportar. EN_TRANSITO y LIQUIDADA solo los decide oficina. */
    public const ESTADOS_DE_CAMPO = ['PENDIENTE', 'ACEPTADA', 'RECHAZADA', 'NO_RECOGIDA', 'CANCELADA'];

    public function authorize(): bool
    {
        if ($this->user()?->rol !== RolUsuario::ACOPIADOR) {
            abort(Response::HTTP_FORBIDDEN, 'Este endpoint solo está disponible para el rol ACOPIADOR.');
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        // El id viaja en la URL: se valida junto al resto para que un id mal formado responda
        // 422 con `errors.id` (no un 404 que la app no sabría distinguir de una ruta inexistente).
        $this->merge(['id' => $this->route('id')]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'id' => ['required', 'uuid'],
            'proveedor_id' => ['required', 'uuid'],
            'acopiador_id' => ['required', 'uuid'],
            'centro_acopio_id' => ['required', 'uuid', 'exists:centros_acopio,id'],
            'fecha' => ['required', 'date_format:Y-m-d'],
            'turno' => ['required', Rule::enum(Turno::class)],
            'volumen_litros' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'cantidad_porongos' => ['required', 'integer', 'min:0'],
            'volumen_planta_litros' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'estado_tipo' => ['required', Rule::in(self::ESTADOS_DE_CAMPO)],
            'estado_motivo_rechazo' => ['nullable', 'required_if:estado_tipo,RECHAZADA', Rule::enum(MotivoRechazo::class)],
            'estado_motivo_no_recogida' => ['nullable', 'string', 'max:255'],
            'estado_cancelacion_motivo' => ['nullable', 'string', 'max:255'],
            'estado_cancelacion_fecha_hora' => ['nullable', 'required_if:estado_tipo,CANCELADA', 'date'],
        ];
    }
}
