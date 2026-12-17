<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Infrastructure\Persistence\Eloquent\Acopiador;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio;
use App\Infrastructure\Persistence\Eloquent\Entrega;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Cubre el contrato de docs/api-contrato.md, Fase 5: GET /api/v1/sync/bajada/productor.
 * Aislamiento entre productores (RN-29), ventana de la primera sincronización, bajada
 * incremental y roles sin acceso.
 */
class SyncBajadaProductorApiTest extends TestCase
{
    use RefreshDatabase;

    private const RUTA = '/api/v1/sync/bajada/productor';

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function crearProductor(array $datosProveedor = []): Usuario
    {
        return Usuario::factory()->productor(Proveedor::factory()->create($datosProveedor))->create();
    }

    /** @param array<string, mixed> $cambios */
    private function crearEntrega(Usuario|Proveedor $de, array $cambios = []): Entrega
    {
        $entrega = new Entrega;
        $entrega->forceFill(array_merge([
            'id' => (string) Str::uuid(),
            'proveedor_id' => $de instanceof Usuario ? $de->proveedor_id : $de->id,
            'acopiador_id' => null,
            'centro_acopio_id' => CentroAcopio::factory()->create()->id,
            'fecha' => now()->format('Y-m-d'),
            'turno' => 'MANANA',
            'volumen_litros' => 24.5,
            'cantidad_porongos' => 2,
            'estado_tipo' => 'Aceptada',
        ], $cambios))->save();

        return $entrega->fresh();
    }

    public function test_sin_token_responde_401(): void
    {
        $this->getJson(self::RUTA)->assertUnauthorized();
    }

    public function test_roles_distintos_a_productor_responden_403(): void
    {
        $centro = CentroAcopio::factory()->create();
        $acopiador = Acopiador::factory()->create(['centro_acopio_id' => $centro->id]);

        foreach ([Usuario::factory()->create(), Usuario::factory()->acopiador($acopiador)->create()] as $usuario) {
            Sanctum::actingAs($usuario);

            $this->getJson(self::RUTA)
                ->assertStatus(403)
                ->assertJson(['message' => 'Este endpoint solo está disponible para el rol PRODUCTOR.']);
        }
    }

    public function test_productor_no_puede_usar_la_bajada_del_acopiador(): void
    {
        Sanctum::actingAs($this->crearProductor());

        $this->getJson('/api/v1/sync/bajada')->assertStatus(403);
    }

    public function test_desde_con_formato_invalido_responde_422(): void
    {
        Sanctum::actingAs($this->crearProductor());

        $this->getJson(self::RUTA.'?desde=no-es-una-fecha')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['desde']);
    }

    public function test_primera_sincronizacion_trae_sus_entregas_su_proveedor_y_los_centros(): void
    {
        $productor = $this->crearProductor(['nombre' => 'Rosa Quispe Mamani']);
        $centro = CentroAcopio::factory()->create(['nombre' => 'Huata Centro']);
        $entrega = $this->crearEntrega($productor, ['centro_acopio_id' => $centro->id, 'volumen_planta_litros' => 24]);
        Sanctum::actingAs($productor);

        $respuesta = $this->getJson(self::RUTA);

        $respuesta->assertOk();
        $respuesta->assertJsonStructure([
            'servidor_hasta', 'proveedor_id', 'entregas_desde_fecha',
            'proveedor' => ['id', 'nombre', 'documento', 'telefono', 'sector', 'entrega_directa_en_planta',
                'numero_vacas', 'calificacion', 'activo', 'actualizado_en'],
            'centros_acopio' => [['id', 'nombre', 'tipo_centro', 'activo', 'actualizado_en']],
            'entregas' => [['id', 'proveedor_id', 'acopiador_id', 'centro_acopio_id', 'fecha', 'turno',
                'volumen_litros', 'cantidad_porongos', 'volumen_planta_litros', 'estado_tipo',
                'estado_motivo_rechazo', 'estado_motivo_no_recogida', 'estado_transportista_id',
                'estado_hora_salida', 'estado_liquidacion_id', 'estado_cancelacion_motivo',
                'estado_cancelacion_fecha_hora', 'actualizado_en']],
        ]);
        $respuesta->assertJsonPath('proveedor_id', $productor->proveedor_id);
        $respuesta->assertJsonPath('proveedor.nombre', 'Rosa Quispe Mamani');
        $respuesta->assertJsonCount(1, 'entregas');
        $respuesta->assertJsonPath('entregas.0.id', $entrega->id);
        $respuesta->assertJsonPath('entregas.0.centro_acopio_id', $centro->id);
        $respuesta->assertJsonPath('entregas.0.fecha', now()->format('Y-m-d'));
        $respuesta->assertJsonPath('entregas.0.turno', 'MANANA');
        // Decimales como string, igual que el resto de /api/v1.
        $respuesta->assertJsonPath('entregas.0.volumen_litros', '24.50');
        $respuesta->assertJsonPath('entregas.0.volumen_planta_litros', '24.00');
        $respuesta->assertJsonPath('entregas.0.cantidad_porongos', 2);
        $respuesta->assertJsonPath('entregas.0.estado_tipo', 'ACEPTADA');
        $this->assertTrue(collect($respuesta->json('centros_acopio'))->pluck('id')->contains($centro->id));
    }

    public function test_un_productor_nunca_recibe_entregas_de_otro(): void
    {
        $productorA = $this->crearProductor();
        $productorB = $this->crearProductor();
        $deA = $this->crearEntrega($productorA);
        $deB = $this->crearEntrega($productorB);

        Sanctum::actingAs($productorA);
        $respuesta = $this->getJson(self::RUTA);

        $respuesta->assertOk();
        $ids = collect($respuesta->json('entregas'))->pluck('id');
        $this->assertSame([$deA->id], $ids->all());
        $this->assertFalse($ids->contains($deB->id));
        $respuesta->assertJsonPath('proveedor.id', $productorA->proveedor_id);
    }

    public function test_no_hay_parametro_que_permita_pedir_las_entregas_de_otro_proveedor(): void
    {
        $productorA = $this->crearProductor();
        $productorB = $this->crearProductor();
        $this->crearEntrega($productorB);

        Sanctum::actingAs($productorA);
        $respuesta = $this->getJson(self::RUTA.'?proveedor_id='.$productorB->proveedor_id);

        $respuesta->assertOk();
        $respuesta->assertJsonPath('proveedor_id', $productorA->proveedor_id);
        $respuesta->assertJsonCount(0, 'entregas');
    }

    public function test_cada_estado_guardado_sale_con_el_catalogo_estado_tipo_del_contrato(): void
    {
        $productor = $this->crearProductor();
        $usuarioOficina = Usuario::factory()->create();
        $liquidacionId = (string) Str::uuid();
        $casos = [
            'PENDIENTE' => ['estado_tipo' => 'Pendiente'],
            'ACEPTADA' => ['estado_tipo' => 'Aceptada'],
            'RECHAZADA' => ['estado_tipo' => 'Rechazada', 'estado_motivo_rechazo' => 'DENSIDAD_FUERA_DE_RANGO'],
            'NO_RECOGIDA' => ['estado_tipo' => 'NoRecogida', 'estado_motivo_no_recogida' => 'No había nadie'],
            'EN_TRANSITO' => ['estado_tipo' => 'EnTransitoAPlanta', 'estado_transportista_id' => 'T-1', 'estado_hora_salida' => '2026-10-12 09:15:00'],
            'LIQUIDADA' => ['estado_tipo' => 'Liquidada', 'estado_liquidacion_id' => $liquidacionId],
            'CANCELADA' => ['estado_tipo' => 'Cancelada', 'estado_cancelacion_motivo' => 'Error de registro',
                'estado_cancelacion_por' => $usuarioOficina->id, 'estado_cancelacion_fecha_hora' => '2026-10-12 10:00:00'],
        ];
        $idPorEstado = [];
        foreach ($casos as $estadoContrato => $columnas) {
            $idPorEstado[$estadoContrato] = $this->crearEntrega($productor, $columnas)->id;
        }

        Sanctum::actingAs($productor);
        $porId = collect($this->getJson(self::RUTA)->assertOk()->json('entregas'))->keyBy('id');

        foreach ($idPorEstado as $estadoContrato => $id) {
            $this->assertSame($estadoContrato, $porId[$id]['estado_tipo']);
        }
        $this->assertSame('DENSIDAD_FUERA_DE_RANGO', $porId[$idPorEstado['RECHAZADA']]['estado_motivo_rechazo']);
        $this->assertSame('No había nadie', $porId[$idPorEstado['NO_RECOGIDA']]['estado_motivo_no_recogida']);
        $this->assertSame('T-1', $porId[$idPorEstado['EN_TRANSITO']]['estado_transportista_id']);
        $this->assertSame('2026-10-12T09:15:00-05:00', $porId[$idPorEstado['EN_TRANSITO']]['estado_hora_salida']);
        $this->assertSame($liquidacionId, $porId[$idPorEstado['LIQUIDADA']]['estado_liquidacion_id']);
        $this->assertSame('Error de registro', $porId[$idPorEstado['CANCELADA']]['estado_cancelacion_motivo']);
        $this->assertSame('2026-10-12T10:00:00-05:00', $porId[$idPorEstado['CANCELADA']]['estado_cancelacion_fecha_hora']);
        // Quién canceló es un usuario de oficina: no se expone al productor.
        $this->assertArrayNotHasKey('estado_cancelacion_por', $porId[$idPorEstado['CANCELADA']]);
    }

    public function test_primera_sincronizacion_solo_trae_los_ultimos_90_dias(): void
    {
        Carbon::setTestNow('2026-10-12 08:00:00');
        $productor = $this->crearProductor();
        $enElBorde = $this->crearEntrega($productor, ['fecha' => '2026-07-14']);
        $fueraDeVentana = $this->crearEntrega($productor, ['fecha' => '2026-07-13']);
        Sanctum::actingAs($productor);

        $respuesta = $this->getJson(self::RUTA);

        $respuesta->assertOk();
        $respuesta->assertJsonPath('entregas_desde_fecha', '2026-07-14');
        $ids = collect($respuesta->json('entregas'))->pluck('id');
        $this->assertTrue($ids->contains($enElBorde->id));
        $this->assertFalse($ids->contains($fueraDeVentana->id));
    }

    public function test_bajada_incremental_solo_devuelve_las_entregas_modificadas_desde_el_cursor(): void
    {
        Carbon::setTestNow('2026-10-12 08:00:00');
        $productor = $this->crearProductor();
        $otro = $this->crearProductor();
        $sinCambios = $this->crearEntrega($productor);
        $queCambia = $this->crearEntrega($productor, ['estado_tipo' => 'Aceptada']);
        // Fuera de la ventana inicial: en incremental igual llega si cambia.
        $antigua = $this->crearEntrega($productor, ['fecha' => '2026-01-05']);
        $ajena = $this->crearEntrega($otro);
        Sanctum::actingAs($productor);

        Carbon::setTestNow('2026-10-12 08:00:01');
        $desde = urlencode(now()->format('Y-m-d\TH:i:sP'));

        $vacia = $this->getJson(self::RUTA.'?desde='.$desde);
        $vacia->assertOk();
        $vacia->assertJsonCount(0, 'entregas');
        $vacia->assertJsonCount(0, 'centros_acopio');
        $vacia->assertJsonPath('entregas_desde_fecha', null);
        // El proveedor propio viaja siempre, también en incrementales.
        $vacia->assertJsonPath('proveedor.id', $productor->proveedor_id);

        Carbon::setTestNow('2026-10-12 08:00:02');
        $queCambia->forceFill(['estado_tipo' => 'Liquidada', 'estado_liquidacion_id' => (string) Str::uuid()])->save();
        $antigua->forceFill(['volumen_planta_litros' => 20])->save();
        $ajena->forceFill(['volumen_planta_litros' => 20])->save();

        $incremental = $this->getJson(self::RUTA.'?desde='.$desde);
        $incremental->assertOk();
        $porId = collect($incremental->json('entregas'))->keyBy('id');
        $this->assertEqualsCanonicalizing([$queCambia->id, $antigua->id], $porId->keys()->all());
        $this->assertSame('LIQUIDADA', $porId[$queCambia->id]['estado_tipo']);
        $this->assertFalse($porId->has($sinCambios->id));
        $this->assertFalse($porId->has($ajena->id));
    }

    public function test_servidor_hasta_es_inclusivo_y_no_pierde_cambios_del_mismo_segundo(): void
    {
        Carbon::setTestNow('2026-10-12 08:00:00');
        $productor = $this->crearProductor();
        $entrega = $this->crearEntrega($productor);
        Sanctum::actingAs($productor);

        $servidorHasta = $this->getJson(self::RUTA)->assertOk()->json('servidor_hasta');
        $this->assertSame('2026-10-12T08:00:00-05:00', $servidorHasta);

        // Cambio en el mismo segundo del corte: el reloj sigue congelado.
        $entrega->forceFill(['estado_tipo' => 'Rechazada', 'estado_motivo_rechazo' => 'PH_FUERA_DE_RANGO'])->save();

        $segunda = $this->getJson(self::RUTA.'?desde='.urlencode($servidorHasta));
        $segunda->assertOk();
        $segunda->assertJsonPath('entregas.0.id', $entrega->id);
        $segunda->assertJsonPath('entregas.0.estado_tipo', 'RECHAZADA');
    }

    public function test_proveedor_dado_de_baja_sigue_viendo_su_historial_y_llega_inactivo(): void
    {
        $productor = $this->crearProductor();
        $entrega = $this->crearEntrega($productor);
        Proveedor::find($productor->proveedor_id)->delete();
        Sanctum::actingAs($productor);

        $respuesta = $this->getJson(self::RUTA);

        $respuesta->assertOk();
        $respuesta->assertJsonPath('proveedor.activo', false);
        $respuesta->assertJsonPath('entregas.0.id', $entrega->id);
    }

    public function test_cuenta_productor_sin_proveedor_vinculado_responde_403(): void
    {
        $productor = $this->crearProductor();
        // La validación del panel impide crear esta cuenta; se fuerza para cubrir la defensa.
        $productor->forceFill(['proveedor_id' => null])->saveQuietly();
        Sanctum::actingAs($productor->fresh());

        $this->getJson(self::RUTA)
            ->assertStatus(403)
            ->assertJson(['message' => 'La cuenta no tiene un proveedor vinculado.']);
    }
}
