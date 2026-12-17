<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Acopiadores\EliminarAcopiador;
use App\Application\Acopiadores\GuardarAcopiador;
use App\Application\Liquidaciones\GenerarLiquidacionesSemana;
use App\Application\Usuarios\CrearUsuario;
use App\Domain\Enums\RolUsuario;
use App\Domain\Exceptions\AcopiadorConHistorialException;
use App\Domain\Exceptions\NombreUsuarioYaExisteException;
use App\Domain\ValueObjects\Sector;
use App\Domain\ValueObjects\Vehiculo;
use App\Infrastructure\Persistence\Eloquent\Acopiador;
use App\Application\Rutas\CerrarRutasVencidas;
use App\Application\Rutas\GuardarRutaAcopio;
use App\Domain\Enums\EstadoRuta;
use App\Domain\Services\CicloSemanal;
use App\Http\Controllers\Controller;
use App\Infrastructure\Persistence\Eloquent\Liquidacion;
use App\Infrastructure\Persistence\Eloquent\PagoEntrega;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use App\Infrastructure\Persistence\Eloquent\RutaAcopio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Acciones del ADMINISTRADOR desde la app que se hacen EN LÍNEA (docs/api-contrato.md, Fase 11):
 * guardar/borrar rutas y generar liquidaciones. En línea porque las reglas las decide el servidor
 * con datos que el teléfono no tiene completos (un proveedor solo en una ruta vigente, un
 * acopiador con una sola ruta en curso, el precio vigente de cada día). Mismos casos de uso que
 * la web. Errores de negocio: 422, nunca 404.
 */
final class AdminEnLineaController extends Controller
{
    public function guardarRuta(Request $request, string $id, GuardarRutaAcopio $casoDeUso): JsonResponse
    {
        // Las rutas de días pasados que quedaron abiertas se cierran solas (regla por día).
        app(CerrarRutasVencidas::class)->ejecutar(new \DateTimeImmutable('today'));

        $datos = $request->merge(['id' => $id])->validate([
            'id' => ['required', 'uuid'],
            'nombre' => ['required', 'string', 'max:150'],
            'acopiador_id' => ['required', 'uuid', 'exists:acopiadores,id'],
            'centro_sector_id' => ['required', 'uuid', 'exists:centros_acopio,id'],
            // Una ruta nueva es para hoy o un día siguiente, nunca para atrás (igual que en la web).
            'fecha' => RutaAcopio::whereKey($id)->exists()
                ? ['required', 'date_format:Y-m-d']
                : ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'paradas' => ['array'],
            'paradas.*.proveedor_id' => ['required', 'uuid'],
            'paradas.*.ubicacion_id' => ['nullable', 'uuid'],
        ]);

        $existente = RutaAcopio::find($id);
        if ($existente !== null && $existente->estado === EstadoRuta::FINALIZADA) {
            throw ValidationException::withMessages(['ruta' => 'Esta ruta ya está finalizada: no se puede editar.']);
        }
        // Guardar recrea las paradas: con avance ya registrado se perdería lo que hizo el acopiador.
        if ($existente !== null && $existente->paradas()->where('estado_parada', '!=', 'PENDIENTE')->exists()) {
            throw ValidationException::withMessages(['ruta' => 'El acopiador ya avanzó en esta ruta: no se puede editar desde la app.']);
        }

        try {
            $casoDeUso->ejecutar(
                id: $id,
                nombre: trim($datos['nombre']),
                acopiadorId: $datos['acopiador_id'],
                centroSectorId: $datos['centro_sector_id'],
                fecha: new \DateTimeImmutable($datos['fecha']),
                paradasEnOrden: array_map(
                    fn (array $p) => ['proveedorId' => $p['proveedor_id'], 'ubicacionProveedorId' => $p['ubicacion_id'] ?? null],
                    $datos['paradas'] ?? [],
                ),
            );
        } catch (\DomainException|\InvalidArgumentException $e) {
            // Proveedor en otra ruta vigente, acopiador ocupado, proveedor sin ubicación, etc.
            throw ValidationException::withMessages(['ruta' => $e->getMessage()]);
        }

        return response()->json(['id' => $id, 'aplicado' => true]);
    }

    /** Solo una ruta sin avance (mismo criterio que la app). Una que ya no existe cuenta como borrada. */
    public function eliminarRuta(string $id): JsonResponse
    {
        $ruta = RutaAcopio::find($id);
        if ($ruta === null) {
            return response()->json(['id' => $id, 'eliminada' => true]);
        }
        $conAvance = $ruta->paradas()->where('estado_parada', '!=', 'PENDIENTE')->count();
        if ($ruta->estado === EstadoRuta::FINALIZADA || $conAvance > 0) {
            throw ValidationException::withMessages([
                'ruta' => 'Esta ruta ya tiene avance del acopiador: no se puede eliminar, solo editar en la web.',
            ]);
        }

        DB::transaction(function () use ($ruta) {
            $ruta->paradas()->delete();
            $ruta->delete();
        });

        return response()->json(['id' => $id, 'eliminada' => true]);
    }

    /**
     * Genera (o regenera) las liquidaciones de la semana que empieza en `semana_inicio` (se corrige
     * al jueves de esa semana) y devuelve las de esa semana con sus pagos, para guardarlas en el
     * teléfono. Las que ya tienen pagos se recalculan igual que en la web.
     */
    public function generarLiquidaciones(Request $request, GenerarLiquidacionesSemana $casoDeUso): JsonResponse
    {
        $datos = $request->validate(['semana_inicio' => ['required', 'date_format:Y-m-d']]);
        $semana = CicloSemanal::inicioDeSemana(new \DateTimeImmutable($datos['semana_inicio']));

        $resultados = $casoDeUso->ejecutar($semana);

        $nombres = Proveedor::withTrashed()->pluck('nombre', 'id');
        $errores = collect($resultados)->reject->fueExitoso()
            ->map(fn ($r) => ($nombres[$r->proveedorId] ?? 'Proveedor').': '.$r->error)
            ->values()->all();

        $liquidaciones = Liquidacion::with('pagos')
            ->whereDate('semana_inicio', $semana->format('Y-m-d'))
            ->get()
            ->map(fn (Liquidacion $l) => [
                'id' => $l->id,
                'proveedor_id' => $l->proveedor_id,
                'semana_inicio' => $l->semana_inicio->format('Y-m-d'),
                'fecha_pago' => $l->fecha_pago->format('Y-m-d'),
                'litros_aceptados' => number_format((float) $l->litros_aceptados, 2, '.', ''),
                'monto_bruto' => number_format((float) $l->monto_bruto, 2, '.', ''),
                'monto_final' => number_format((float) $l->monto_final, 2, '.', ''),
                'tiene_sancion_pendiente_de_monto' => (bool) $l->tiene_sancion_pendiente_de_monto,
                'pagos' => $l->pagos->map(fn (PagoEntrega $p) => [
                    'id' => $p->id,
                    'monto' => number_format((float) $p->monto, 2, '.', ''),
                    'fecha_hora' => $p->fecha_hora->format('Y-m-d\TH:i:sP'),
                    'metodo_pago' => $p->metodo_pago,
                    'encargado_id' => $p->encargado_id,
                    'notas' => $p->notas,
                ])->values()->all(),
            ])->values()->all();

        return response()->json([
            'semana_inicio' => $semana->format('Y-m-d'),
            'generadas' => collect($resultados)->filter->fueExitoso()->count(),
            'errores' => $errores,
            'liquidaciones' => $liquidaciones,
        ]);
    }

    /**
     * Crea o edita la ficha de un acopiador (mismo caso de uso que la web). Al crearla, si viene
     * `nombre_usuario`, también crea su cuenta de acceso con una contraseña temporal — la única
     * vez que se puede ver, igual que en la pantalla Usuarios de la web.
     */
    public function guardarAcopiador(Request $request, string $id, GuardarAcopiador $guardar, CrearUsuario $crearUsuario): JsonResponse
    {
        $datos = $request->merge(['id' => $id])->validate([
            'id' => ['required', 'uuid'],
            'nombre' => ['required', 'string', 'max:150'],
            'centro_acopio_id' => ['required', 'uuid', 'exists:centros_acopio,id'],
            'vehiculo' => ['required', Rule::in(Vehiculo::TODOS)],
            'sectores_asignados' => ['required', 'array', 'min:1'],
            'sectores_asignados.*' => [Rule::in(Sector::TODOS)],
            'nombre_usuario' => ['nullable', 'string', 'min:3', 'max:60', 'regex:/^[a-z0-9._-]+$/'],
        ], [
            'sectores_asignados.required' => 'Selecciona al menos un sector.',
            'nombre_usuario.regex' => 'El usuario solo puede tener minúsculas, números, punto, guion o guion bajo.',
        ]);

        $esNuevo = Acopiador::whereKey($id)->doesntExist();

        try {
            $cuenta = DB::transaction(function () use ($datos, $id, $esNuevo, $guardar, $crearUsuario) {
                $guardar->ejecutar(
                    id: $id,
                    nombre: trim($datos['nombre']),
                    centroAcopioId: $datos['centro_acopio_id'],
                    vehiculo: $datos['vehiculo'],
                    sectoresAsignados: array_values($datos['sectores_asignados']),
                );

                if (! $esNuevo || blank($datos['nombre_usuario'] ?? null)) {
                    return null;
                }

                return $crearUsuario->ejecutar(
                    nombreUsuario: $datos['nombre_usuario'],
                    nombreCompleto: trim($datos['nombre']),
                    rol: RolUsuario::ACOPIADOR,
                    acopiadorId: $id,
                    proveedorId: null,
                );
            });
        } catch (NombreUsuarioYaExisteException) {
            throw ValidationException::withMessages(['nombre_usuario' => 'Ese nombre de usuario ya existe: elige otro.']);
        }

        $acopiador = Acopiador::findOrFail($id);

        return response()->json([
            'acopiador' => [
                'id' => $acopiador->id,
                'nombre' => $acopiador->nombre,
                'centro_acopio_id' => $acopiador->centro_acopio_id,
                'vehiculo' => $acopiador->vehiculo,
                'sectores_asignados' => array_values($acopiador->sectores_asignados ?? []),
            ],
            'cuenta' => $cuenta === null ? null : [
                'usuario' => $cuenta->usuario->nombreUsuario,
                'contrasena_temporal' => $cuenta->contrasenaTemporal,
            ],
        ]);
    }

    /**
     * Elimina un acopiador sin historial (sin rutas ni entregas) junto con su cuenta. Con
     * historial responde 422 con el motivo; si ya no existe, responde como eliminado.
     */
    public function eliminarAcopiador(string $id, EliminarAcopiador $eliminar): JsonResponse
    {
        try {
            $eliminar->ejecutar($id);
        } catch (AcopiadorConHistorialException $e) {
            throw ValidationException::withMessages(['acopiador' => $e->getMessage()]);
        }

        return response()->json(['id' => $id, 'eliminado' => true]);
    }
}
