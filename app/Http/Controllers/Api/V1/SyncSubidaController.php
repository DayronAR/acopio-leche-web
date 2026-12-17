<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Entregas\SubirEntregaDeCampo;
use App\Application\Rutas\RegistrarAvanceRuta;
use App\Domain\Entrega;
use App\Domain\Enums\EstadoParada;
use App\Domain\Enums\MotivoRechazo;
use App\Domain\Enums\Turno;
use App\Domain\EstadoEntrega\Aceptada;
use App\Domain\EstadoEntrega\Cancelada;
use App\Domain\EstadoEntrega\EnTransitoAPlanta;
use App\Domain\EstadoEntrega\EstadoEntrega;
use App\Domain\EstadoEntrega\Liquidada;
use App\Domain\EstadoEntrega\NoRecogida;
use App\Domain\EstadoEntrega\Pendiente;
use App\Domain\EstadoEntrega\Rechazada;
use App\Domain\Exceptions\EntregaYaRegistradaEnElDiaException;
use App\Domain\ParadaRuta as ParadaRutaDominio;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SubirAvanceRutaApiRequest;
use App\Http\Requests\Api\V1\SubirEntregaApiRequest;
use App\Infrastructure\Persistence\Eloquent\Entrega as EntregaEloquent;
use App\Infrastructure\Persistence\Eloquent\ParadaRuta as ParadaRutaEloquent;
use App\Infrastructure\Persistence\Eloquent\RutaAcopio as RutaAcopioEloquent;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Subida de lo capturado en campo por la app móvil (docs/api-contrato.md, Fase 4). A diferencia
 * de SyncController (bajada, solo lectura, Eloquent directo), aquí se ESCRIBE: las reglas de
 * negocio viven en los casos de uso (SubirEntregaDeCampo, RegistrarAvanceRuta → CerrarRuta) y
 * este controlador solo decide lo que depende de quién hace la petición — que la entrega y la
 * ruta sean del acopiador autenticado — y traduce a/desde el JSON del contrato.
 */
final class SyncSubidaController extends Controller
{
    public function __construct(
        private readonly SubirEntregaDeCampo $subirEntrega,
        private readonly RegistrarAvanceRuta $registrarAvance,
    ) {}

    public function entrega(SubirEntregaApiRequest $request): JsonResponse
    {
        $datos = $request->validated();
        $usuario = $request->user();

        if ($datos['acopiador_id'] !== $usuario->acopiador_id) {
            throw ValidationException::withMessages([
                'acopiador_id' => 'La entrega está registrada a nombre de otro acopiador.',
            ]);
        }

        $proveedorEsDeUnaRutaSuya = ParadaRutaEloquent::where('proveedor_id', $datos['proveedor_id'])
            ->whereHas('ruta', fn ($query) => $query->where('acopiador_id', $usuario->acopiador_id))
            ->exists();

        if (! $proveedorEsDeUnaRutaSuya) {
            throw ValidationException::withMessages([
                'proveedor_id' => 'El proveedor no pertenece a ninguna ruta de este acopiador.',
            ]);
        }

        // Un id que ya existe a nombre de otro acopiador no se pisa (la tabla admite acopiador
        // nulo por nullOnDelete: esas filas tampoco son de quien hace la petición).
        $duenoActual = EntregaEloquent::whereKey($datos['id'])->first();
        if ($duenoActual !== null && $duenoActual->acopiador_id !== $usuario->acopiador_id) {
            throw ValidationException::withMessages([
                'id' => 'Ya existe una entrega con este id registrada por otro acopiador.',
            ]);
        }

        try {
            $resultado = $this->subirEntrega->ejecutar(new Entrega(
                id: $datos['id'],
                proveedorId: $datos['proveedor_id'],
                acopiadorId: $datos['acopiador_id'],
                centroAcopioId: $datos['centro_acopio_id'],
                fecha: new \DateTimeImmutable($datos['fecha']),
                turno: Turno::from($datos['turno']),
                volumenLitros: (float) $datos['volumen_litros'],
                estado: $this->estadoDesdeContrato($datos, $usuario->id),
                cantidadPorongos: (int) $datos['cantidad_porongos'],
                volumenPlantaLitros: isset($datos['volumen_planta_litros']) ? (float) $datos['volumen_planta_litros'] : null,
            ));
        } catch (EntregaYaRegistradaEnElDiaException $e) {
            // 422: la app la marca con este motivo en Pendientes en vez de reintentarla para siempre.
            throw ValidationException::withMessages(['proveedor_id' => $e->getMessage()]);
        }

        return response()->json([
            'id' => $resultado->entrega->id,
            'estado_tipo' => $this->estadoAContrato($resultado->entrega->estado),
            'aplicada' => $resultado->aplicada,
            'actualizado_en' => $this->formatoFechaHora(EntregaEloquent::find($resultado->entrega->id)?->updated_at),
        ]);
    }

    public function avanceRuta(SubirAvanceRutaApiRequest $request): JsonResponse
    {
        $datos = $request->validated();
        $usuario = $request->user();

        // 422 y no 404: la app trata un 404 como "el servidor todavía no tiene este endpoint" y
        // lo reintentaría para siempre. Una ruta eliminada o reasignada es un problema del dato.
        $esSuya = RutaAcopioEloquent::whereKey($datos['ruta_id'])
            ->where('acopiador_id', $usuario->acopiador_id)
            ->exists();

        if (! $esSuya) {
            throw ValidationException::withMessages([
                'ruta_id' => 'La ruta no existe o ya no está asignada a este acopiador.',
            ]);
        }

        $estadosPorProveedor = [];
        foreach ($datos['paradas'] as $parada) {
            $estadosPorProveedor[$parada['proveedor_id']] = EstadoParada::from($parada['estado_parada']);
        }

        $cierre = $datos['cierre'] ?? null;

        $resultado = $this->registrarAvance->ejecutar(
            rutaId: $datos['ruta_id'],
            estadosPorProveedor: $estadosPorProveedor,
            volumenDescargadoLitros: $cierre === null ? null : (float) $cierre['volumen_descargado_litros'],
            fechaHoraCierre: $cierre === null ? null : $this->aHoraDelServidor($cierre['fecha_hora_cierre']),
        );

        $ruta = $resultado->ruta;

        return response()->json([
            'id' => $ruta->id,
            'estado' => $ruta->estado->value,
            'volumen_descargado_litros' => $ruta->volumenDescargadoLitros === null
                ? null
                : number_format((float) $ruta->volumenDescargadoLitros, 2, '.', ''),
            'fecha_hora_cierre' => $this->formatoFechaHora($ruta->fechaHoraCierre),
            'actualizado_en' => $this->formatoFechaHora(RutaAcopioEloquent::find($ruta->id)?->updated_at),
            'paradas' => array_map(fn (ParadaRutaDominio $parada) => [
                'proveedor_id' => $parada->proveedorId,
                'estado_parada' => $parada->estadoParada->value,
            ], $ruta->paradas),
            'proveedores_ignorados' => $resultado->proveedoresIgnorados,
        ]);
    }

    /** @param array<string, mixed> $datos */
    private function estadoDesdeContrato(array $datos, string $usuarioId): EstadoEntrega
    {
        return match ($datos['estado_tipo']) {
            'PENDIENTE' => new Pendiente,
            'ACEPTADA' => new Aceptada,
            'RECHAZADA' => new Rechazada(MotivoRechazo::from($datos['estado_motivo_rechazo'])),
            // El motivo es texto libre y la app permite dejarlo vacío; el dominio lo exige no
            // nulo, así que se usa el mismo texto por defecto que muestra la app.
            'NO_RECOGIDA' => new NoRecogida($datos['estado_motivo_no_recogida'] ?? 'Visita sin acopio'),
            // canceladaPor es siempre el usuario autenticado (FK a users): no se confía en un id
            // de usuario mandado por el cliente.
            'CANCELADA' => new Cancelada(
                $datos['estado_cancelacion_motivo'] ?? 'Cancelada por error de registro',
                $usuarioId,
                $this->aHoraDelServidor($datos['estado_cancelacion_fecha_hora']),
            ),
            default => throw new \LogicException("estado_tipo no manejado: {$datos['estado_tipo']}"),
        };
    }

    private function estadoAContrato(EstadoEntrega $estado): string
    {
        return match (true) {
            $estado instanceof Pendiente => 'PENDIENTE',
            $estado instanceof Aceptada => 'ACEPTADA',
            $estado instanceof Rechazada => 'RECHAZADA',
            $estado instanceof NoRecogida => 'NO_RECOGIDA',
            $estado instanceof EnTransitoAPlanta => 'EN_TRANSITO',
            $estado instanceof Liquidada => 'LIQUIDADA',
            $estado instanceof Cancelada => 'CANCELADA',
            default => throw new \LogicException('EstadoEntrega no manejado: '.$estado::class),
        };
    }

    private function aHoraDelServidor(string $iso): \DateTimeImmutable
    {
        return Carbon::parse($iso)->setTimezone(config('app.timezone'))->toDateTimeImmutable();
    }

    private function formatoFechaHora(?\DateTimeInterface $valor): ?string
    {
        return $valor === null
            ? null
            : Carbon::instance($valor)->setTimezone(config('app.timezone'))->format('Y-m-d\TH:i:sP');
    }
}
