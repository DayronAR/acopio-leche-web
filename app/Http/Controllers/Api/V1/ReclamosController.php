<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Reclamos\RegistrarReclamo;
use App\Application\Reclamos\ResolverReclamo;
use App\Domain\Enums\RolUsuario;
use App\Domain\Enums\TipoReclamo;
use App\Domain\Exceptions\ReclamoInvalidoException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ResolverReclamoApiRequest;
use App\Http\Requests\Api\V1\SubirReclamoApiRequest;
use App\Infrastructure\Persistence\Eloquent\Reclamo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Reclamos del productor (docs/api-contrato.md, Fase 9): la subida desde la app del productor
 * (con cola sin señal, por eso es idempotente por id), la resolución del ADMINISTRADOR y la foto
 * de evidencia. Los errores de negocio son 422, nunca 404 (la app trata un 404 como "el servidor
 * todavía no tiene este endpoint").
 */
final class ReclamosController extends Controller
{
    use SerializaReclamos;

    /** Disco privado: la foto solo se ve a través de este controlador o de la web, con sesión. */
    private const DISCO = 'local';

    public function subir(SubirReclamoApiRequest $request, RegistrarReclamo $casoDeUso): JsonResponse
    {
        $datos = $request->validated();
        $usuario = $request->user();

        $existente = Reclamo::find($datos['id']);
        $fotoRuta = null;
        if ($existente === null && $request->hasFile('foto')) {
            $fotoRuta = $request->file('foto')->storeAs('reclamos', $datos['id'].'.'.$request->file('foto')->extension(), self::DISCO);
        }

        try {
            [$reclamo, $creado] = $casoDeUso->ejecutar(
                id: $datos['id'],
                proveedorId: (string) $usuario->proveedor_id,
                usuarioId: (string) $usuario->id,
                tipo: TipoReclamo::from($datos['tipo']),
                entregaId: $datos['entrega_id'] ?? null,
                liquidacionId: $datos['liquidacion_id'] ?? null,
                litrosReclamados: isset($datos['litros_reclamados']) ? (float) $datos['litros_reclamados'] : null,
                justificacion: $datos['justificacion'],
                fecha: Carbon::parse($datos['fecha'])->setTimezone(config('app.timezone')),
                fotoRuta: $fotoRuta,
            );
        } catch (ReclamoInvalidoException $e) {
            if ($fotoRuta !== null) {
                Storage::disk(self::DISCO)->delete($fotoRuta);
            }
            throw ValidationException::withMessages([$e->campo => $e->getMessage()]);
        }

        return response()->json(['reclamo' => $this->serializarReclamo($reclamo->load(['proveedor', 'entrega', 'liquidacion'])), 'aplicado' => $creado]);
    }

    public function resolver(ResolverReclamoApiRequest $request, string $id, ResolverReclamo $casoDeUso): JsonResponse
    {
        try {
            $resumen = $casoDeUso->ejecutar(
                $id,
                $request->validated('decision') === 'ACEPTAR',
                $request->validated('respuesta'),
                (string) $request->user()->id,
            );
        } catch (ReclamoInvalidoException $e) {
            throw ValidationException::withMessages([$e->campo => $e->getMessage()]);
        }

        $reclamo = Reclamo::with(['proveedor', 'entrega', 'liquidacion'])->findOrFail($id);

        return response()->json(['reclamo' => $this->serializarReclamo($reclamo), 'resumen' => $resumen]);
    }

    /** La ve el ADMINISTRADOR o el productor dueño del reclamo. */
    public function foto(Request $request, string $id): StreamedResponse
    {
        $reclamo = Reclamo::find($id);
        $usuario = $request->user();
        $puedeVer = $reclamo !== null && (
            $usuario->rol === RolUsuario::ADMINISTRADOR
            || ($usuario->rol === RolUsuario::PRODUCTOR && $usuario->proveedor_id === $reclamo->proveedor_id)
        );
        abort_unless($puedeVer, Response::HTTP_FORBIDDEN);
        abort_if($reclamo->foto_ruta === null || ! Storage::disk(self::DISCO)->exists($reclamo->foto_ruta), Response::HTTP_NOT_FOUND);

        return Storage::disk(self::DISCO)->response($reclamo->foto_ruta);
    }
}
