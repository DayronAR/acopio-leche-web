<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Domain\Enums\RolUsuario;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpFoundation\Response;

/** Valida GET /api/v1/sync/bajada/pagos (docs/api-contrato.md, Fase 10). Exclusivo de ENCARGADO_PAGOS. */
final class BajadaPagosApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->user()?->rol !== RolUsuario::ENCARGADO_PAGOS) {
            abort(Response::HTTP_FORBIDDEN, 'Este endpoint solo está disponible para el rol ENCARGADO_PAGOS.');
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
