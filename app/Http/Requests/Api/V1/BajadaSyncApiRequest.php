<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Domain\Enums\RolUsuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Response;

/**
 * Valida GET /api/v1/sync/bajada (docs/api-contrato.md). La autorización por rol vive aquí (no
 * en un middleware genérico) para poder devolver el mensaje específico del contrato: este
 * endpoint es, por ahora, exclusivo del rol ACOPIADOR.
 */
final class BajadaSyncApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->user()?->rol !== RolUsuario::ACOPIADOR) {
            abort(Response::HTTP_FORBIDDEN, 'Este endpoint solo está disponible para el rol ACOPIADOR.');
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
