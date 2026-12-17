<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\GeneracionDatos;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Manda en cada respuesta de la API la generación de los datos del servidor: si la app ve una
 * distinta a la que tenía, el sistema se vació y borra su copia local sola (sin que el usuario
 * tenga que borrar los datos de la app desde Ajustes).
 */
final class AgregarGeneracionDatos
{
    public function handle(Request $request, Closure $next): Response
    {
        $respuesta = $next($request);
        $respuesta->headers->set('X-Datos-Generacion', GeneracionDatos::actual());

        return $respuesta;
    }
}
