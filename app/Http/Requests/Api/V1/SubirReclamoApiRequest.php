<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Domain\Enums\RolUsuario;
use App\Domain\Enums\TipoReclamo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/**
 * Valida POST /api/v1/sync/reclamos/{id} (docs/api-contrato.md, Fase 9). Exclusivo del PRODUCTOR
 * con su proveedor vinculado. Es `multipart/form-data` (la foto es opcional) y por eso POST y no
 * PUT: PHP no lee archivos de un PUT multipart.
 */
final class SubirReclamoApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->user()?->rol !== RolUsuario::PRODUCTOR) {
            abort(Response::HTTP_FORBIDDEN, 'Este endpoint solo está disponible para el rol PRODUCTOR.');
        }
        if ($this->user()->proveedor_id === null) {
            abort(Response::HTTP_FORBIDDEN, 'La cuenta no tiene un proveedor vinculado.');
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['id' => $this->route('id')]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'id' => ['required', 'uuid'],
            'tipo' => ['required', Rule::enum(TipoReclamo::class)],
            'entrega_id' => ['nullable', 'uuid'],
            'liquidacion_id' => ['nullable', 'uuid'],
            'litros_reclamados' => ['nullable', 'numeric', 'min:0.1', 'max:10000'],
            'justificacion' => ['required', 'string', 'max:1000'],
            'fecha' => ['required', 'date'],
            'foto' => ['nullable', 'image', 'max:6144'],
        ];
    }
}
