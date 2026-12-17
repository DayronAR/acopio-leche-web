<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\Domain\ValueObjects\Sector;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Valida el body de POST/PUT /api/proveedores. Sin autorización propia: la autorización por rol
 * (ADMINISTRADOR) envuelve la ruta entera (middleware `rol:`, ver routes/api.php), no vive aquí.
 */
final class GuardarProveedorApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Opcional a propósito: el cliente Ktor siempre manda el id que generó localmente
            // (ProveedorDto.id no es nullable), y el servidor debe conservarlo tal cual en vez
            // de generar uno propio — si no, el proveedor sincronizado queda con dos ids
            // distintos (el local y el del servidor) y el próximo PUT/DELETE del cliente
            // apunta a un id que ya no existe.
            'id' => ['nullable', 'uuid'],
            'nombre' => ['required', 'string', 'max:255'],
            'documento' => ['required', 'string', 'max:255'],
            'telefono' => ['required', 'string', 'max:255'],
            'sector' => ['required', 'string', Rule::in(Sector::TODOS)],
            'entrega_directa_en_planta' => ['required', 'boolean'],
            'numero_vacas' => ['required', 'integer', 'min:0'],
            'calificacion' => ['required', 'string', Rule::in(['A', 'B', 'C'])],
            'activo' => ['required', 'boolean'],
        ];
    }
}
