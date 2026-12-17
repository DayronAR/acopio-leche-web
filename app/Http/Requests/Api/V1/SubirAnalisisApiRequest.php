<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Domain\Enums\CriterioAnalisis;
use App\Domain\Enums\OrigenDatoAnalisis;
use App\Domain\Enums\RolUsuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/**
 * Valida PUT /api/v1/sync/analisis/{id} (docs/api-contrato.md, Fase 6). En la app móvil el análisis
 * de calidad lo registra el ADMINISTRADOR (pantalla "Calidad"), así que este endpoint es suyo.
 * Viaja la lectura cruda del LactoScan, no el resultado: lo clasifica el servidor con sus rangos.
 */
final class SubirAnalisisApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->user()?->rol !== RolUsuario::ADMINISTRADOR) {
            abort(Response::HTTP_FORBIDDEN, 'Este endpoint solo está disponible para el rol ADMINISTRADOR.');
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
            'entrega_id' => ['required', 'uuid'],
            'fecha' => ['required', 'date'],
            'lectura' => ['required', 'array'],
            'lectura.densidad' => ['nullable', 'numeric', 'min:0', 'required_without_all:lectura.grasa,lectura.proteina,lectura.lactosa,lectura.temperatura,lectura.ph,lectura.porcentaje_agua_anadida'],
            'lectura.grasa' => ['nullable', 'numeric', 'min:0', 'required_without_all:lectura.densidad,lectura.proteina,lectura.lactosa,lectura.temperatura,lectura.ph,lectura.porcentaje_agua_anadida'],
            'lectura.proteina' => ['nullable', 'numeric', 'min:0', 'required_without_all:lectura.densidad,lectura.grasa,lectura.lactosa,lectura.temperatura,lectura.ph,lectura.porcentaje_agua_anadida'],
            'lectura.lactosa' => ['nullable', 'numeric', 'min:0', 'required_without_all:lectura.densidad,lectura.grasa,lectura.proteina,lectura.temperatura,lectura.ph,lectura.porcentaje_agua_anadida'],
            'lectura.temperatura' => ['nullable', 'numeric'],
            'lectura.ph' => ['nullable', 'numeric', 'min:0', 'max:14'],
            'lectura.porcentaje_agua_anadida' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'criterio_seleccion' => ['nullable', Rule::enum(CriterioAnalisis::class)],
            'origen_dato' => ['required', Rule::enum(OrigenDatoAnalisis::class)],
            'firma_productor_presente' => ['required', 'boolean'],
        ];
    }
}
