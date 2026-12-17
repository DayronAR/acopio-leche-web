<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Enums\EstadoRuta;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\BajadaAdministradorApiRequest;
use App\Http\Requests\Api\V1\BajadaPagosApiRequest;
use App\Http\Requests\Api\V1\BajadaProductorApiRequest;
use App\Http\Requests\Api\V1\BajadaSyncApiRequest;
use App\Infrastructure\Persistence\Eloquent\Acopiador as AcopiadorEloquent;
use App\Infrastructure\Persistence\Eloquent\AnalisisCalidad as AnalisisCalidadEloquent;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio as CentroAcopioEloquent;
use App\Infrastructure\Persistence\Eloquent\Entrega as EntregaEloquent;
use App\Infrastructure\Persistence\Eloquent\Liquidacion as LiquidacionEloquent;
use App\Infrastructure\Persistence\Eloquent\PagoEntrega as PagoEntregaEloquent;
use App\Infrastructure\Persistence\Eloquent\ParadaRuta as ParadaRutaEloquent;
use App\Infrastructure\Persistence\Eloquent\PrecioTemporada as PrecioTemporadaEloquent;
use App\Infrastructure\Persistence\Eloquent\Proveedor as ProveedorEloquent;
use App\Infrastructure\Persistence\Eloquent\RangoCalidad as RangoCalidadEloquent;
use App\Infrastructure\Persistence\Eloquent\Reclamo as ReclamoEloquent;
use App\Infrastructure\Persistence\Eloquent\RutaAcopio as RutaAcopioEloquent;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

/**
 * Bajada incremental de sincronización para la app móvil (docs/api-contrato.md). Lee los
 * modelos Eloquent directamente, sin pasar por los repositorios/casos de uso de negocio — mismo
 * criterio ya documentado en Api\ProveedorController: el "qué mandar y cómo marcar una baja"
 * para sincronización es un detalle de esta capa, no una regla de negocio que ya exista en
 * App\Application.
 */
final class SyncController extends Controller
{
    use SerializaReclamos;

    /**
     * Primera sincronización del productor (sin `desde`): solo las entregas de los últimos
     * tantos días. El historial más antiguo se consulta en el panel web; el celular necesita el
     * día, la semana en curso y un pasado reciente (docs/api-contrato.md, Fase 5).
     */
    public const DIAS_VENTANA_INICIAL_PRODUCTOR = 90;

    /**
     * Primera sincronización del administrador (sin `desde`): entregas, rutas y análisis de los
     * últimos tantos días — cubre el panel, la semana de acopio en curso y la liquidación de la
     * semana anterior (docs/api-contrato.md, Fase 7).
     */
    public const DIAS_VENTANA_INICIAL_ADMINISTRADOR = 30;

    /** Fase 10: semanas que baja el encargado de pagos la primera vez (unas 8 semanas). */
    public const DIAS_VENTANA_INICIAL_PAGOS = 56;

    /** Días de entregas que baja el acopiador (hoy y ayer): solo para la regla de una por día. */
    public const DIAS_ENTREGAS_RECIENTES_ACOPIADOR = 1;

    /**
     * `estado_tipo` del contrato para cada valor guardado en `entregas.estado_tipo` — el mismo
     * catálogo que usa la subida (SyncSubidaController::estadoAContrato).
     */
    private const ESTADO_TIPO_A_CONTRATO = [
        'Pendiente' => 'PENDIENTE',
        'Aceptada' => 'ACEPTADA',
        'Rechazada' => 'RECHAZADA',
        'NoRecogida' => 'NO_RECOGIDA',
        'EnTransitoAPlanta' => 'EN_TRANSITO',
        'Liquidada' => 'LIQUIDADA',
        'Cancelada' => 'CANCELADA',
    ];

    public function bajada(BajadaSyncApiRequest $request): JsonResponse
    {
        // Capturado ANTES de cualquier consulta: así, un registro modificado mientras esta
        // petición todavía se está resolviendo queda con updated_at >= este mismo instante y
        // por lo tanto calificará en la SIGUIENTE sincronización — nunca se pierde (ver "mismo
        // segundo" en docs/api-contrato.md).
        $servidorHasta = now();

        $desdeParametro = $request->validated('desde');
        $desde = $desdeParametro === null
            ? null
            : Carbon::parse($desdeParametro)->setTimezone(config('app.timezone'));

        $acopiadorId = $request->user()->acopiador_id;

        $proveedorIds = ParadaRutaEloquent::whereHas(
            'ruta',
            fn ($query) => $query->where('acopiador_id', $acopiadorId),
        )->distinct()->pluck('proveedor_id')->all();

        return response()->json([
            'servidor_hasta' => $this->formatoFechaHora($servidorHasta),
            'acopiador_id' => $acopiadorId,
            'rutas_en_curso_ids' => $this->obtenerIdsDeRutasEnCurso($acopiadorId),
            'rutas' => $this->obtenerRutas($acopiadorId, $desde),
            'proveedores' => $this->obtenerProveedores($proveedorIds, $desde),
            'centros_acopio' => $this->obtenerCentrosAcopio($desde),
            'precios_temporada' => $this->obtenerPreciosTemporada($desde),
            'rangos_calidad' => $this->obtenerRangosCalidad($desde),
            // Las entregas de hoy y ayer de SUS productores (las de cualquier acopiador o de la
            // web): así un celular nuevo o reinstalado también sabe quién ya entregó hoy y no
            // deja registrar la misma leche dos veces (regla de una entrega por día).
            'entregas' => $this->obtenerEntregasRecientes($proveedorIds, $desde),
        ]);
    }

    private function obtenerEntregasRecientes(array $proveedorIds, ?Carbon $desde): array
    {
        if ($proveedorIds === []) {
            return [];
        }

        return EntregaEloquent::whereIn('proveedor_id', $proveedorIds)
            ->whereDate('fecha', '>=', now()->subDays(self::DIAS_ENTREGAS_RECIENTES_ACOPIADOR)->format('Y-m-d'))
            ->when($desde !== null, fn ($q) => $q->where('updated_at', '>=', $desde))
            ->orderBy('fecha')
            ->get()
            ->map(fn (EntregaEloquent $entrega) => $this->serializarEntrega($entrega))
            ->all();
    }

    /**
     * Bajada del rol PRODUCTOR (RN-29): sus propias entregas y lo mínimo para mostrarlas con
     * nombres. El filtro es SIEMPRE el `proveedor_id` de la cuenta autenticada — no existe
     * ningún parámetro con el que el cliente pueda pedir las de otro proveedor.
     */
    public function bajadaProductor(BajadaProductorApiRequest $request): JsonResponse
    {
        $servidorHasta = now();

        $desdeParametro = $request->validated('desde');
        $desde = $desdeParametro === null
            ? null
            : Carbon::parse($desdeParametro)->setTimezone(config('app.timezone'));

        $proveedorId = $request->user()->proveedor_id;
        $ventanaDesde = $desde === null
            ? $servidorHasta->copy()->subDays(self::DIAS_VENTANA_INICIAL_PRODUCTOR)->format('Y-m-d')
            : null;

        $proveedor = ProveedorEloquent::withTrashed()->find($proveedorId);

        return response()->json([
            'servidor_hasta' => $this->formatoFechaHora($servidorHasta),
            'proveedor_id' => $proveedorId,
            'entregas_desde_fecha' => $ventanaDesde,
            // Siempre, también en incrementales: es una sola fila y así un celular recién
            // instalado nunca se queda mostrando el id en vez del nombre.
            'proveedor' => $proveedor === null ? null : $this->serializarProveedor($proveedor),
            'centros_acopio' => $this->obtenerCentrosAcopio($desde),
            'entregas' => $this->obtenerEntregasDelProveedor($proveedorId, $desde, $ventanaDesde),
            // Fase 9: sus pagos (liquidaciones con los pagos registrados) y sus reclamos.
            'liquidaciones' => $this->obtenerLiquidacionesDelProveedor($proveedorId, $desde, $ventanaDesde),
            'reclamos' => $this->obtenerReclamos($proveedorId, $desde, $ventanaDesde),
        ]);
    }

    /**
     * Bajada del rol ADMINISTRADOR (docs/api-contrato.md, Fase 7): lo que leen sus pantallas de la
     * app (Panel, Centros de acopio, Asignar ruta, Conciliación, Calidad, Liquidaciones) de TODOS
     * los acopiadores. Las entregas, rutas y análisis de la primera sincronización se limitan a
     * los últimos DIAS_VENTANA_INICIAL_ADMINISTRADOR días; el historial completo está en la web.
     */
    public function bajadaAdministrador(BajadaAdministradorApiRequest $request): JsonResponse
    {
        $servidorHasta = now();

        $desdeParametro = $request->validated('desde');
        $desde = $desdeParametro === null
            ? null
            : Carbon::parse($desdeParametro)->setTimezone(config('app.timezone'));

        $ventanaDesde = $desde === null
            ? $servidorHasta->copy()->subDays(self::DIAS_VENTANA_INICIAL_ADMINISTRADOR)->format('Y-m-d')
            : null;

        return response()->json([
            'servidor_hasta' => $this->formatoFechaHora($servidorHasta),
            'ventana_desde_fecha' => $ventanaDesde,
            'acopiadores' => $this->obtenerAcopiadores(),
            'centros_acopio' => $this->obtenerCentrosAcopio($desde),
            'precios_temporada' => $this->obtenerPreciosTemporada($desde),
            'rangos_calidad' => $this->obtenerRangosCalidad($desde),
            'rutas' => $this->obtenerRutasDeTodos($desde, $ventanaDesde),
            'entregas' => $this->obtenerEntregasDeTodos($desde, $ventanaDesde),
            'analisis_calidad' => $this->obtenerAnalisisDeTodos($desde, $ventanaDesde),
            // Fase 9: reclamos de todos los productores (los pendientes, siempre).
            'reclamos' => $this->obtenerReclamos(null, $desde, $ventanaDesde),
            // Fase 11: liquidaciones (con pagos) generadas en el servidor, y TODOS los ids de rutas
            // desde `rutas_ids_desde_fecha`, también en incrementales: así el teléfono borra las
            // rutas que se eliminaron en el servidor (una baja no aparece como "cambio").
            'liquidaciones' => $this->obtenerLiquidacionesDelProveedor(null, $desde, $ventanaDesde),
            'rutas_ids_desde_fecha' => $servidorHasta->copy()->subDays(self::DIAS_VENTANA_INICIAL_ADMINISTRADOR)->format('Y-m-d'),
            'rutas_ids' => RutaAcopioEloquent::whereDate('fecha', '>=', $servidorHasta->copy()->subDays(self::DIAS_VENTANA_INICIAL_ADMINISTRADOR)->format('Y-m-d'))
                ->pluck('id')
                ->all(),
        ]);
    }

    /**
     * Bajada del rol ENCARGADO_PAGOS (docs/api-contrato.md, Fase 10): las liquidaciones de todos
     * los productores con sus pagos (de la app y de la web) y el padrón para ver los nombres. La
     * primera vez, las de los últimos DIAS_VENTANA_INICIAL_PAGOS días; luego, lo que cambió.
     */
    public function bajadaPagos(BajadaPagosApiRequest $request): JsonResponse
    {
        $servidorHasta = now();

        $desdeParametro = $request->validated('desde');
        $desde = $desdeParametro === null
            ? null
            : Carbon::parse($desdeParametro)->setTimezone(config('app.timezone'));

        $ventanaDesde = $desde === null
            ? $servidorHasta->copy()->subDays(self::DIAS_VENTANA_INICIAL_PAGOS)->format('Y-m-d')
            : null;

        $proveedores = ProveedorEloquent::withTrashed()
            ->when($desde !== null, fn ($q) => $q->where('updated_at', '>=', $desde))
            ->orderBy('nombre')
            ->get()
            ->map(fn (ProveedorEloquent $p) => $this->serializarProveedor($p))
            ->all();

        return response()->json([
            'servidor_hasta' => $this->formatoFechaHora($servidorHasta),
            'ventana_desde_fecha' => $ventanaDesde,
            'proveedores' => $proveedores,
            'liquidaciones' => $this->obtenerLiquidacionesDelProveedor(null, $desde, $ventanaDesde),
        ]);
    }

    /**
     * Siempre la lista COMPLETA, también en incrementales: es una tabla chica y no tiene baja
     * lógica, así que es la única forma de que el celular se entere de una ficha eliminada.
     */
    private function obtenerAcopiadores(): array
    {
        return AcopiadorEloquent::orderBy('nombre')->get()
            ->map(fn (AcopiadorEloquent $acopiador) => [
                'id' => $acopiador->id,
                'nombre' => $acopiador->nombre,
                'centro_acopio_id' => $acopiador->centro_acopio_id,
                'vehiculo' => $acopiador->vehiculo,
                'sectores_asignados' => array_values($acopiador->sectores_asignados ?? []),
                'actualizado_en' => $this->formatoFechaHora($acopiador->updated_at),
            ])
            ->all();
    }

    private function obtenerRutasDeTodos(?Carbon $desde, ?string $ventanaDesde): array
    {
        $query = RutaAcopioEloquent::query();

        if ($desde === null) {
            $query->whereDate('fecha', '>=', $ventanaDesde);
        } else {
            // Misma detección de cambios que la Fase 3: la ruta o cualquiera de sus paradas.
            $query->where(function ($sub) use ($desde) {
                $sub->where('updated_at', '>=', $desde)
                    ->orWhereHas('paradas', fn ($q) => $q->where('updated_at', '>=', $desde));
            });
        }

        return $query->with('paradas.ubicacionProveedor')
            ->orderBy('fecha')
            ->orderBy('id')
            ->get()
            ->map(fn (RutaAcopioEloquent $ruta) => $this->serializarRuta($ruta))
            ->all();
    }

    private function obtenerEntregasDeTodos(?Carbon $desde, ?string $ventanaDesde): array
    {
        $query = EntregaEloquent::query();

        if ($desde === null) {
            $query->whereDate('fecha', '>=', $ventanaDesde);
        } else {
            $query->where('updated_at', '>=', $desde);
        }

        return $query->orderBy('fecha', 'desc')->orderBy('id')->get()
            ->map(fn (EntregaEloquent $entrega) => $this->serializarEntrega($entrega))
            ->all();
    }

    private function obtenerAnalisisDeTodos(?Carbon $desde, ?string $ventanaDesde): array
    {
        $query = AnalisisCalidadEloquent::query();

        if ($desde === null) {
            // Los de las entregas que bajan en esta misma respuesta.
            $query->whereHas('entrega', fn ($q) => $q->whereDate('fecha', '>=', $ventanaDesde));
        } else {
            $query->where('updated_at', '>=', $desde);
        }

        return $query->orderBy('fecha', 'desc')->orderBy('id')->get()
            ->map(fn (AnalisisCalidadEloquent $analisis) => [
                'id' => $analisis->id,
                'entrega_id' => $analisis->entrega_id,
                'tecnico_id' => $analisis->tecnico_id,
                'fecha' => $this->formatoFechaHora($analisis->fecha),
                'criterio_seleccion' => $analisis->criterio_seleccion->value,
                'origen_dato' => $analisis->origen_dato->value,
                'firma_productor_presente' => (bool) $analisis->firma_productor_presente,
                'resultado_tipo' => $analisis->resultado_tipo,
                'resultado_densidad' => $this->decimal($analisis->resultado_densidad, 3),
                'resultado_acidez' => $this->decimal($analisis->resultado_acidez, 3),
                'resultado_grasa' => $this->decimal($analisis->resultado_grasa, 3),
                'resultado_proteina' => $this->decimal($analisis->resultado_proteina, 3),
                'resultado_lactosa' => $this->decimal($analisis->resultado_lactosa, 3),
                'resultado_temperatura' => $this->decimal($analisis->resultado_temperatura, 3),
                'resultado_ph' => $this->decimal($analisis->resultado_ph, 3),
                'resultado_motivo' => $analisis->resultado_motivo,
                'resultado_valor_medido' => $this->decimal($analisis->resultado_valor_medido, 3),
                'resultado_rango_min' => $this->decimal($analisis->resultado_rango_min, 3),
                'resultado_rango_max' => $this->decimal($analisis->resultado_rango_max, 3),
                'resultado_indicio' => $analisis->resultado_indicio,
                'resultado_porcentaje_agua' => $this->decimal($analisis->resultado_porcentaje_agua, 2),
                'actualizado_en' => $this->formatoFechaHora($analisis->updated_at),
            ])
            ->all();
    }

    private function obtenerEntregasDelProveedor(string $proveedorId, ?Carbon $desde, ?string $ventanaDesde): array
    {
        $query = EntregaEloquent::where('proveedor_id', $proveedorId);

        if ($desde === null) {
            $query->whereDate('fecha', '>=', $ventanaDesde);
        } else {
            $query->where('updated_at', '>=', $desde);
        }

        return $query->orderBy('fecha', 'desc')->orderBy('id')->get()
            ->map(fn (EntregaEloquent $entrega) => $this->serializarEntrega($entrega))
            ->all();
    }

    private function serializarEntrega(EntregaEloquent $entrega): array
    {
        return [
            'id' => $entrega->id,
            'proveedor_id' => $entrega->proveedor_id,
            'acopiador_id' => $entrega->acopiador_id,
            'centro_acopio_id' => $entrega->centro_acopio_id,
            'fecha' => $entrega->fecha->format('Y-m-d'),
            'turno' => $entrega->turno->value,
            'volumen_litros' => $this->decimal($entrega->volumen_litros, 2),
            'cantidad_porongos' => (int) $entrega->cantidad_porongos,
            'volumen_planta_litros' => $this->decimal($entrega->volumen_planta_litros, 2),
            'estado_tipo' => self::ESTADO_TIPO_A_CONTRATO[$entrega->estado_tipo]
                ?? throw new \LogicException("estado_tipo desconocido: {$entrega->estado_tipo}"),
            'estado_motivo_rechazo' => $entrega->estado_motivo_rechazo,
            'estado_motivo_no_recogida' => $entrega->estado_motivo_no_recogida,
            'estado_transportista_id' => $entrega->estado_transportista_id,
            'estado_hora_salida' => $this->formatoFechaHora($entrega->estado_hora_salida),
            'estado_liquidacion_id' => $entrega->estado_liquidacion_id,
            'estado_cancelacion_motivo' => $entrega->estado_cancelacion_motivo,
            'estado_cancelacion_fecha_hora' => $this->formatoFechaHora($entrega->estado_cancelacion_fecha_hora),
            'actualizado_en' => $this->formatoFechaHora($entrega->updated_at),
        ];
    }

    /**
     * Lista COMPLETA (nunca filtrada por `desde`) de las rutas vigentes del acopiador. Una ruta
     * eliminada o reasignada a otro acopiador deja de calificar en `rutas` sin que ningún
     * timestamp lo delate, así que el cliente la detecta por ausencia: toda ruta local EN_CURSO
     * de este acopiador que no figure aquí ya no le pertenece (docs/api-contrato.md).
     *
     * @return list<string>
     */
    private function obtenerIdsDeRutasEnCurso(string $acopiadorId): array
    {
        return RutaAcopioEloquent::where('acopiador_id', $acopiadorId)
            ->where('estado', EstadoRuta::EN_CURSO->value)
            ->orderBy('fecha')
            ->pluck('id')
            ->all();
    }

    private function obtenerRutas(string $acopiadorId, ?Carbon $desde): array
    {
        $query = RutaAcopioEloquent::where('acopiador_id', $acopiadorId);

        if ($desde === null) {
            $query->where('estado', EstadoRuta::EN_CURSO->value);
        } else {
            // Una ruta cuenta como modificada si cambió ella misma O si cambió cualquiera de
            // sus paradas: RutaAcopioRepositorioEloquent::guardar() reemplaza todas las paradas
            // en cada guardado, así que sus timestamps son la señal real de cambio cuando lo
            // único que se tocó fue la lista de paradas.
            $query->where(function ($sub) use ($desde) {
                $sub->where('updated_at', '>=', $desde)
                    ->orWhereHas('paradas', fn ($q) => $q->where('updated_at', '>=', $desde));
            });
        }

        return $query->with('paradas.ubicacionProveedor')
            ->orderBy('fecha')
            ->get()
            ->map(fn (RutaAcopioEloquent $ruta) => $this->serializarRuta($ruta))
            ->all();
    }

    private function serializarRuta(RutaAcopioEloquent $ruta): array
    {
        return [
            'id' => $ruta->id,
            'nombre' => $ruta->nombre,
            'acopiador_id' => $ruta->acopiador_id,
            'centro_sector_id' => $ruta->centro_sector_id,
            'fecha' => $ruta->fecha->format('Y-m-d'),
            'estado' => $ruta->estado->value,
            'volumen_descargado_litros' => $this->decimal($ruta->volumen_descargado_litros, 2),
            'fecha_hora_cierre' => $this->formatoFechaHora($ruta->fecha_hora_cierre),
            'actualizado_en' => $this->formatoFechaHora($ruta->updated_at),
            'paradas' => $ruta->paradas->map(fn (ParadaRutaEloquent $parada) => $this->serializarParada($parada))->all(),
        ];
    }

    private function serializarParada(ParadaRutaEloquent $parada): array
    {
        $ubicacion = $parada->ubicacionProveedor;

        return [
            'id' => $parada->id,
            'orden' => $parada->orden,
            'proveedor_id' => $parada->proveedor_id,
            'estado_parada' => $parada->estado_parada->value,
            'ubicacion' => $ubicacion === null ? null : [
                'id' => $ubicacion->id,
                'nombre' => $ubicacion->nombre,
                'latitud' => $this->decimal($ubicacion->latitud, 6),
                'longitud' => $this->decimal($ubicacion->longitud, 6),
                'referencia' => $ubicacion->referencia,
            ],
        ];
    }

    /** @param list<string> $proveedorIds */
    private function obtenerProveedores(array $proveedorIds, ?Carbon $desde): array
    {
        if ($proveedorIds === []) {
            return [];
        }

        $query = ProveedorEloquent::withTrashed()->whereIn('id', $proveedorIds);

        if ($desde !== null) {
            $query->where('updated_at', '>=', $desde);
        }

        return $query->orderBy('nombre')->get()
            ->map(fn (ProveedorEloquent $proveedor) => $this->serializarProveedor($proveedor))
            ->all();
    }

    private function serializarProveedor(ProveedorEloquent $proveedor): array
    {
        return [
            'id' => $proveedor->id,
            'nombre' => $proveedor->nombre,
            'documento' => $proveedor->documento,
            'telefono' => $proveedor->telefono,
            'sector' => $proveedor->sector,
            'entrega_directa_en_planta' => (bool) $proveedor->entrega_directa_en_planta,
            'numero_vacas' => (int) $proveedor->numero_vacas,
            'calificacion' => $proveedor->calificacion->value,
            // Baja lógica combinada (docs/api-contrato.md): activa de negocio (RN-11/12) Y
            // no eliminada (soft delete de /api/proveedores) — cualquiera de las dos apaga
            // el flag para la app móvil, que no necesita distinguir el motivo.
            'activo' => (bool) $proveedor->activo && $proveedor->deleted_at === null,
            'actualizado_en' => $this->formatoFechaHora($proveedor->updated_at),
        ];
    }

    private function obtenerCentrosAcopio(?Carbon $desde): array
    {
        $query = CentroAcopioEloquent::query();

        if ($desde !== null) {
            $query->where('updated_at', '>=', $desde);
        }

        return $query->orderBy('nombre')->get()
            ->map(fn (CentroAcopioEloquent $centro) => [
                'id' => $centro->id,
                'nombre' => $centro->nombre,
                'ubicacion' => $centro->ubicacion,
                'latitud' => $this->decimal($centro->latitud, 6),
                'longitud' => $this->decimal($centro->longitud, 6),
                'capacidad_litros_dia' => $this->decimal($centro->capacidad_litros_dia, 2),
                'capacidad_tanque_litros' => $this->decimal($centro->capacidad_tanque_litros, 2),
                'tipo_centro' => $centro->tipo_centro->value,
                'activo' => (bool) $centro->activo,
                'actualizado_en' => $this->formatoFechaHora($centro->updated_at),
            ])
            ->all();
    }

    private function obtenerPreciosTemporada(?Carbon $desde): array
    {
        $query = PrecioTemporadaEloquent::query();

        if ($desde !== null) {
            $query->where('updated_at', '>=', $desde);
        }

        return $query->orderBy('fecha_inicio', 'desc')->get()
            ->map(fn (PrecioTemporadaEloquent $precio) => [
                'id' => $precio->id,
                'nombre_temporada' => $precio->nombre_temporada,
                'fecha_inicio' => $precio->fecha_inicio->format('Y-m-d'),
                'fecha_fin' => $precio->fecha_fin->format('Y-m-d'),
                'precio_por_litro' => $this->decimal($precio->precio_por_litro, 3),
                'actualizado_en' => $this->formatoFechaHora($precio->updated_at),
            ])
            ->all();
    }

    private function obtenerRangosCalidad(?Carbon $desde): array
    {
        $query = RangoCalidadEloquent::query();

        if ($desde !== null) {
            $query->where('updated_at', '>=', $desde);
        }

        return $query->orderBy('parametro')->get()
            ->map(fn (RangoCalidadEloquent $rango) => [
                'id' => $rango->id,
                'parametro' => $rango->parametro->value,
                'rango_min' => $this->decimal($rango->rango_min, 3),
                'rango_max' => $this->decimal($rango->rango_max, 3),
                'actualizado_en' => $this->formatoFechaHora($rango->updated_at),
            ])
            ->all();
    }

    /**
     * Incremental: las liquidaciones que cambiaron O que recibieron un pago desde `desde` (un pago
     * nuevo no toca la fila de la liquidación). Siempre con TODOS sus pagos, así el teléfono
     * reemplaza la liquidación entera.
     */
    private function obtenerLiquidacionesDelProveedor(?string $proveedorId, ?Carbon $desde, ?string $ventanaDesde): array
    {
        $query = LiquidacionEloquent::with('pagos')
            ->when($proveedorId !== null, fn ($q) => $q->where('proveedor_id', $proveedorId));

        if ($desde === null) {
            $query->whereDate('semana_inicio', '>=', $ventanaDesde);
        } else {
            $query->where(fn ($q) => $q->where('updated_at', '>=', $desde)
                ->orWhereHas('pagos', fn ($p) => $p->where('updated_at', '>=', $desde)));
        }

        return $query->orderByDesc('semana_inicio')->get()
            ->map(fn (LiquidacionEloquent $l) => [
                'id' => $l->id,
                'proveedor_id' => $l->proveedor_id,
                'semana_inicio' => $l->semana_inicio->format('Y-m-d'),
                'fecha_pago' => $l->fecha_pago->format('Y-m-d'),
                'litros_aceptados' => $this->decimal($l->litros_aceptados, 2),
                'monto_bruto' => $this->decimal($l->monto_bruto, 2),
                'monto_final' => $this->decimal($l->monto_final, 2),
                'tiene_sancion_pendiente_de_monto' => (bool) $l->tiene_sancion_pendiente_de_monto,
                'pagos' => $l->pagos->sortBy('fecha_hora')->values()->map(fn (PagoEntregaEloquent $p) => [
                    'id' => $p->id,
                    'monto' => $this->decimal($p->monto, 2),
                    'fecha_hora' => $this->formatoFechaHora($p->fecha_hora),
                    'metodo_pago' => $p->metodo_pago,
                    'encargado_id' => $p->encargado_id,
                    'notas' => $p->notas,
                ])->all(),
            ])
            ->all();
    }

    /**
     * Reclamos de un proveedor (productor) o de todos (`null`, administrador). Primera vez: los de
     * la ventana más TODOS los pendientes, aunque sean viejos; incremental: los que cambiaron.
     */
    private function obtenerReclamos(?string $proveedorId, ?Carbon $desde, ?string $ventanaDesde): array
    {
        $query = ReclamoEloquent::with(['proveedor', 'entrega', 'liquidacion'])
            ->when($proveedorId !== null, fn ($q) => $q->where('proveedor_id', $proveedorId));

        if ($desde === null) {
            $query->where(fn ($q) => $q->whereDate('fecha', '>=', $ventanaDesde)->orWhere('estado', 'PENDIENTE'));
        } else {
            $query->where('updated_at', '>=', $desde);
        }

        return $query->orderByDesc('fecha')->get()
            ->map(fn (ReclamoEloquent $r) => $this->serializarReclamo($r))
            ->all();
    }

    private function decimal(float|string|null $valor, int $decimales): ?string
    {
        return $valor === null ? null : number_format((float) $valor, $decimales, '.', '');
    }

    private function formatoFechaHora(?\DateTimeInterface $valor): ?string
    {
        return $valor?->format('Y-m-d\TH:i:sP');
    }
}
