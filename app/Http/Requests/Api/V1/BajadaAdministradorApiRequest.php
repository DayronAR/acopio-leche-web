<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Domain\Enums\RolUsuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Response;

/**
 * Valida GET /api/v1/sync/bajada/administrador (docs/api-contrato.md, Fase 7). Exclusivo del rol
 * ADMINISTRADOR: es la única bajada que trae datos de todos los acopiadores y proveedores a la vez.
 */
final class BajadaAdministradorApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->user()?->rol !== RolUsuario::ADMINISTRADOR) {
            abort(Response::HTTP_FORBIDDEN, 'Este endpoint solo está disponible para el rol ADMINISTRADOR.');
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
