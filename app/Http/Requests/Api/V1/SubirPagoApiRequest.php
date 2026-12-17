<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Domain\Enums\RolUsuario;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpFoundation\Response;

/**
 * Valida PUT /api/v1/sync/pagos/{id} (docs/api-contrato.md, Fase 10): un pago registrado en la app
 * por el ENCARGADO_PAGOS. Mismas reglas que el formulario de la pantalla web de Pagos.
 */
final class SubirPagoApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->user()?->rol !== RolUsuario::ENCARGADO_PAGOS) {
            abort(Response::HTTP_FORBIDDEN, 'Este endpoint solo está disponible para el rol ENCARGADO_PAGOS.');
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
            'liquidacion_id' => ['required', 'uuid'],
            'monto' => ['required', 'numeric', 'min:0.01'],
            'fecha_hora' => ['required', 'date'],
            'metodo_pago' => ['required', 'in:EFECTIVO,DEPOSITO'],
            'notas' => ['nullable', 'string', 'max:255'],
        ];
    }
}
