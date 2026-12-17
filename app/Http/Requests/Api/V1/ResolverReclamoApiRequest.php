<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

/** Valida POST /api/v1/reclamos/{id}/resolver (Fase 9). El rol ADMINISTRADOR lo exige la ruta. */
final class ResolverReclamoApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'decision' => ['required', 'in:ACEPTAR,RECHAZAR'],
            'respuesta' => ['required', 'string', 'max:1000'],
        ];
    }
}
