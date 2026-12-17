<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Domain\Enums\RolUsuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Response;

/**
 * Valida GET /api/v1/sync/bajada/productor (docs/api-contrato.md, Fase 5). Exclusivo del rol
 * PRODUCTOR y de una cuenta que tenga su proveedor vinculado: de ese `proveedor_id` sale el
 * único filtro de la consulta (RN-29), así que sin él no hay nada que se pueda devolver.
 */
final class BajadaProductorApiRequest extends FormRequest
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

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'desde' => ['nullable', 'date'],
        ];
    }
}
