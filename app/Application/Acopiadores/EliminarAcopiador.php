<?php

declare(strict_types=1);

namespace App\Application\Acopiadores;

use App\Domain\Exceptions\AcopiadorConHistorialException;
use App\Infrastructure\Persistence\Eloquent\Acopiador;
use App\Infrastructure\Persistence\Eloquent\Entrega;
use App\Infrastructure\Persistence\Eloquent\RutaAcopio;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Elimina la ficha de un acopiador junto con su cuenta de acceso (y sus sesiones abiertas).
 * Solo si todavía no tiene rutas ni entregas: con historial se lanza
 * AcopiadorConHistorialException. Si no existe, no hace nada (eliminar es idempotente).
 */
final readonly class EliminarAcopiador
{
    public function ejecutar(string $id): void
    {
        $acopiador = Acopiador::find($id);
        if ($acopiador === null) {
            return;
        }

        $rutas = RutaAcopio::where('acopiador_id', $id)->count();
        $entregas = Entrega::where('acopiador_id', $id)->count();
        if ($rutas > 0 || $entregas > 0) {
            throw new AcopiadorConHistorialException($acopiador->nombre, $rutas, $entregas);
        }

        try {
            DB::transaction(function () use ($acopiador) {
                Usuario::where('acopiador_id', $acopiador->id)->get()->each(function (Usuario $usuario) {
                    $usuario->tokens()->delete();
                    $usuario->delete();
                });
                $acopiador->delete();
            });
        } catch (QueryException) {
            // Su cuenta quedó referenciada en otro registro (p. ej. un análisis o un reclamo).
            throw new AcopiadorConHistorialException($acopiador->nombre, 0, 0);
        }
    }
}
