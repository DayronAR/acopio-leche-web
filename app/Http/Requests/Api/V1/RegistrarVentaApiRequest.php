<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Domain\Enums\TipoDocumentoCliente;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Valida PUT /api/v1/ventas/{id} (docs/api-contrato.md, Fase 8). El rol ADMINISTRADOR lo exige la
 * ruta (middleware `rol`). Mismas reglas de cliente que el formulario web (Livewire\Ventas\
 * Formulario): sin tipo de documento es "cliente varios"; con tipo, número y nombre obligatorios.
 * Las reglas de negocio finas (largo del DNI/RUC, umbral de cliente varios, stock) las aplica el
 * dominio al registrar.
 */
final class RegistrarVentaApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['id' => $this->route('id')]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $conDocumento = filled($this->input('tipo_documento_cliente'));

        return [
            'id' => ['required', 'uuid'],
            'tipo_documento_cliente' => ['nullable', Rule::enum(TipoDocumentoCliente::class)],
            'numero_documento_cliente' => $conDocumento ? ['required', 'string', 'max:20'] : ['prohibited'],
            'nombre_cliente' => $conDocumento ? ['required', 'string', 'max:150'] : ['prohibited'],
            'direccion_cliente' => $conDocumento ? ['nullable', 'string', 'max:255'] : ['prohibited'],
            'lineas' => ['required', 'array', 'min:1'],
            'lineas.*.producto_venta_id' => ['required', 'uuid'],
            'lineas.*.cantidad' => ['required', 'integer', 'min:1'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'lineas.required' => 'Agrega al menos un producto a la venta.',
            'lineas.min' => 'Agrega al menos un producto a la venta.',
            '*.prohibited' => 'Un cliente "varios" no lleva documento, nombre ni dirección.',
        ];
    }
}
