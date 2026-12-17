<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Valida el body de POST /api/v1/auth/login. Sin autorización propia: cualquiera puede intentar
 * loguearse, es el caso de uso IniciarSesion el que decide si las credenciales son válidas.
 */
final class IniciarSesionApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'usuario' => ['required', 'string', 'max:255'],
            'contrasena' => ['required', 'string'],
            // Nombre del token Sanctum (personal_access_tokens.name): identifica el dispositivo
            // desde el que se generó la sesión, para poder revocarla individualmente a futuro.
            'dispositivo' => ['required', 'string', 'max:255'],
        ];
    }
}
