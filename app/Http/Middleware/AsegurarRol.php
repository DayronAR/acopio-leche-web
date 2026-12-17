<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Enums\RolUsuario;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware por rol (Fase 2). El aislamiento de DATOS entre roles (p. ej. un PRODUCTOR viendo
 * solo sus propias entregas) se filtra en la capa de datos, no aquí: esto solo bloquea el
 * acceso a pantallas enteras que no le corresponden a un rol (p. ej. Usuarios es exclusivo de
 * ADMINISTRADOR).
 */
class AsegurarRol
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $usuario = $request->user();

        if ($usuario === null) {
            abort(403);
        }

        $rolesPermitidos = array_map(
            fn (string $rol) => RolUsuario::from($rol),
            $roles,
        );

        if (! in_array($usuario->rol, $rolesPermitidos, strict: true)) {
            abort(403);
        }

        return $next($request);
    }
}
