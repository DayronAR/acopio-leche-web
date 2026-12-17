<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Infrastructure\Persistence\Eloquent\Acopiador;
use App\Infrastructure\Persistence\Eloquent\AnalisisCalidad;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio;
use App\Infrastructure\Persistence\Eloquent\Entrega;
use App\Infrastructure\Persistence\Eloquent\ParadaRuta;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use App\Infrastructure\Persistence\Eloquent\RutaAcopio;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Cubre el contrato de docs/api-contrato.md, Fase 7: GET /api/v1/sync/bajada/administrador.
 * Solo ADMINISTRADOR, datos de todos los acopiadores, ventana de la primera sincronización y
 * bajada incremental.
 */
class SyncBajadaAdministradorApiTest extends TestCase
{
    use RefreshDatabase;

    private const RUTA = '/api/v1/sync/bajada/administrador';

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function crearAdministrador(): Usuario
    {
        return Usuario::factory()->create();
    }

    private function crearAcopiador(array $datos = []): Acopiador
    {
        return Acopiador::factory()->create(array_merge(['centro_acopio_id' => CentroAcopio::factory()->create()->id], $datos));
    }

    /** @param list<Proveedor> $proveedores */
    private function crearRuta(Acopiador $acopiador, array $proveedores, array $cambios = []): RutaAcopio
    {
        $ruta = RutaAcopio::create(array_merge([
            'id' => (string) Str::uuid(),
            'nombre' => 'Ruta de prueba',
            'acopiador_id' => $acopiador->id,
            'centro_sector_id' => $acopiador->centro_acopio_id,
            'fecha' => now()->format('Y-m-d'),
            'estado' => 'EN_CURSO',
        ], $cambios));

        foreach (array_values($proveedores) as $indice => $proveedor) {
            ParadaRuta::create([
                'id' => (string) Str::uuid(),
                'ruta_acopio_id' => $ruta->id,
                'orden' => $indice + 1,
                'proveedor_id' => $proveedor->id,
                'estado_parada' => 'PENDIENTE',
            ]);
        }

        return $ruta->fresh();
    }

    /** @param array<string, mixed> $cambios */
    private function crearEntrega(Acopiador $acopiador, array $cambios = []): Entrega
    {
        $entrega = new Entrega;
        $entrega->forceFill(array_merge([
            'id' => (string) Str::uuid(),
            'proveedor_id' => Proveedor::factory()->create()->id,
            'acopiador_id' => $acopiador->id,
            'centro_acopio_id' => $acopiador->centro_acopio_id,
            'fecha' => now()->format('Y-m-d'),
            'turno' => 'MANANA',
            'volumen_litros' => 24.5,
            'cantidad_porongos' => 2,
            'estado_tipo' => 'Pendiente',
        ], $cambios))->save();

        return $entrega->fresh();
    }

    private function crearAnalisis(Entrega $entrega, Usuario $tecnico): AnalisisCalidad
    {
        $analisis = new AnalisisCalidad;
        $analisis->forceFill([
            'id' => (string) Str::uuid(),
            'entrega_id' => $entrega->id,
            'tecnico_id' => $tecnico->id,
            'fecha' => now(),
            'resultado_tipo' => 'NORMAL',
            'resultado_densidad' => 1.031,
            'resultado_acidez' => 0,
            'resultado_grasa' => 3.5,
            'resultado_proteina' => 3.2,
            'resultado_lactosa' => 4.6,
            'resultado_temperatura' => 6,
            'resultado_ph' => 6.7,
        ])->save();

        return $analisis->fresh();
    }

    public function test_sin_token_responde_401(): void
    {
        $this->getJson(self::RUTA)->assertUnauthorized();
    }

    public function test_roles_distintos_a_administrador_responden_403(): void
    {
        $usuarios = [
            Usuario::factory()->acopiador($this->crearAcopiador())->create(),
            Usuario::factory()->productor(Proveedor::factory()->create())->create(),
            Usuario::factory()->create(['rol' => 'ENCARGADO_PAGOS']),
            Usuario::factory()->create(['rol' => 'PRODUCTOR_LACTEOS']),
        ];

        foreach ($usuarios as $usuario) {
            Sanctum::actingAs($usuario);

            $this->getJson(self::RUTA)
                ->assertStatus(403)
                ->assertJson(['message' => 'Este endpoint solo está disponible para el rol ADMINISTRADOR.']);
        }
    }

    public function test_administrador_sigue_sin_poder_usar_las_bajadas_de_los_otros_roles(): void
    {
        Sanctum::actingAs($this->crearAdministrador());

        $this->getJson('/api/v1/sync/bajada')->assertStatus(403);
        $this->getJson('/api/v1/sync/bajada/productor')->assertStatus(403);
    }

    public function test_desde_con_formato_invalido_responde_422(): void
    {
        Sanctum::actingAs($this->crearAdministrador());

        $this->getJson(self::RUTA.'?desde=no-es-una-fecha')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['desde']);
    }

    public function test_primera_sincronizacion_trae_datos_de_todos_los_acopiadores(): void
    {
        Carbon::setTestNow('2026-10-12 08:00:00');
        $administrador = $this->crearAdministrador();
        $acopiadorA = $this->crearAcopiador(['nombre' => 'Juan Acopiador']);
        $acopiadorB = $this->crearAcopiador(['nombre' => 'Ana Acopiadora']);
        $proveedor = Proveedor::factory()->create();
        $rutaA = $this->crearRuta($acopiadorA, [$proveedor]);
        $rutaB = $this->crearRuta($acopiadorB, [$proveedor], ['estado' => 'FINALIZADA', 'volumen_descargado_litros' => 30]);
        $entregaA = $this->crearEntrega($acopiadorA, ['volumen_planta_litros' => 24]);
        $entregaB = $this->crearEntrega($acopiadorB, ['estado_tipo' => 'Aceptada']);
        $analisis = $this->crearAnalisis($entregaB, $administrador);
        Sanctum::actingAs($administrador);

        $respuesta = $this->getJson(self::RUTA);

        $respuesta->assertOk();
        $respuesta->assertJsonStructure([
            'servidor_hasta', 'ventana_desde_fecha',
            'acopiadores' => [['id', 'nombre', 'centro_acopio_id', 'vehiculo', 'sectores_asignados', 'actualizado_en']],
            'centros_acopio' => [['id', 'nombre', 'tipo_centro', 'activo', 'actualizado_en']],
            'precios_temporada', 'rangos_calidad',
            'rutas' => [['id', 'nombre', 'acopiador_id', 'centro_sector_id', 'fecha', 'estado',
                'volumen_descargado_litros', 'fecha_hora_cierre', 'actualizado_en',
                'paradas' => [['id', 'orden', 'proveedor_id', 'estado_parada', 'ubicacion']]]],
            'entregas' => [['id', 'proveedor_id', 'acopiador_id', 'centro_acopio_id', 'fecha', 'turno',
                'volumen_litros', 'cantidad_porongos', 'volumen_planta_litros', 'estado_tipo', 'actualizado_en']],
            'analisis_calidad' => [['id', 'entrega_id', 'tecnico_id', 'fecha', 'criterio_seleccion', 'origen_dato',
                'firma_productor_presente', 'resultado_tipo', 'resultado_densidad', 'resultado_grasa',
                'resultado_motivo', 'resultado_valor_medido', 'resultado_rango_min', 'resultado_rango_max',
                'resultado_indicio', 'resultado_porcentaje_agua', 'actualizado_en']],
        ]);
        $respuesta->assertJsonPath('servidor_hasta', '2026-10-12T08:00:00-05:00');
        $respuesta->assertJsonPath('ventana_desde_fecha', '2026-09-12');

        $acopiadores = collect($respuesta->json('acopiadores'))->keyBy('id');
        $this->assertSame('Juan Acopiador', $acopiadores[$acopiadorA->id]['nombre']);
        $this->assertSame($acopiadorA->centro_acopio_id, $acopiadores[$acopiadorA->id]['centro_acopio_id']);
        $this->assertTrue($acopiadores->has($acopiadorB->id));

        $centros = collect($respuesta->json('centros_acopio'))->pluck('id');
        $this->assertTrue($centros->contains($acopiadorA->centro_acopio_id));
        $this->assertTrue($centros->contains($acopiadorB->centro_acopio_id));

        $rutas = collect($respuesta->json('rutas'))->keyBy('id');
        $this->assertEqualsCanonicalizing([$rutaA->id, $rutaB->id], $rutas->keys()->all());
        $this->assertSame('FINALIZADA', $rutas[$rutaB->id]['estado']);
        $this->assertSame('30.00', $rutas[$rutaB->id]['volumen_descargado_litros']);
        $this->assertSame($proveedor->id, $rutas[$rutaA->id]['paradas'][0]['proveedor_id']);

        $entregas = collect($respuesta->json('entregas'))->keyBy('id');
        $this->assertEqualsCanonicalizing([$entregaA->id, $entregaB->id], $entregas->keys()->all());
        // Decimales como string y catálogo estado_tipo de la Fase 4.
        $this->assertSame('24.50', $entregas[$entregaA->id]['volumen_litros']);
        $this->assertSame('24.00', $entregas[$entregaA->id]['volumen_planta_litros']);
        $this->assertSame('PENDIENTE', $entregas[$entregaA->id]['estado_tipo']);
        $this->assertSame('ACEPTADA', $entregas[$entregaB->id]['estado_tipo']);
        $this->assertSame($acopiadorB->id, $entregas[$entregaB->id]['acopiador_id']);

        $respuesta->assertJsonCount(1, 'analisis_calidad');
        $respuesta->assertJsonPath('analisis_calidad.0.id', $analisis->id);
        $respuesta->assertJsonPath('analisis_calidad.0.entrega_id', $entregaB->id);
        $respuesta->assertJsonPath('analisis_calidad.0.resultado_tipo', 'NORMAL');
        $respuesta->assertJsonPath('analisis_calidad.0.resultado_grasa', '3.500');
        $respuesta->assertJsonPath('analisis_calidad.0.resultado_motivo', null);
        $respuesta->assertJsonPath('analisis_calidad.0.fecha', '2026-10-12T08:00:00-05:00');
    }

    public function test_primera_sincronizacion_solo_trae_los_ultimos_30_dias(): void
    {
        Carbon::setTestNow('2026-10-12 08:00:00');
        $administrador = $this->crearAdministrador();
        $acopiador = $this->crearAcopiador();
        $otro = $this->crearAcopiador();
        $enElBorde = $this->crearEntrega($acopiador, ['fecha' => '2026-09-12']);
        $fueraDeVentana = $this->crearEntrega($acopiador, ['fecha' => '2026-09-11']);
        $this->crearAnalisis($fueraDeVentana, $administrador);
        $rutaEnElBorde = $this->crearRuta($acopiador, [], ['fecha' => '2026-09-12', 'estado' => 'FINALIZADA']);
        $rutaVieja = $this->crearRuta($otro, [], ['fecha' => '2026-09-11']);
        Sanctum::actingAs($administrador);

        $respuesta = $this->getJson(self::RUTA);

        $respuesta->assertOk();
        $this->assertSame([$enElBorde->id], collect($respuesta->json('entregas'))->pluck('id')->all());
        $this->assertSame([$rutaEnElBorde->id], collect($respuesta->json('rutas'))->pluck('id')->all());
        $this->assertNotContains($rutaVieja->id, collect($respuesta->json('rutas'))->pluck('id'));
        $respuesta->assertJsonCount(0, 'analisis_calidad');
    }

    public function test_bajada_incremental_solo_devuelve_lo_modificado_desde_el_cursor(): void
    {
        Carbon::setTestNow('2026-10-12 08:00:00');
        $administrador = $this->crearAdministrador();
        $acopiador = $this->crearAcopiador();
        $proveedor = Proveedor::factory()->create();
        $rutaSinCambios = $this->crearRuta($acopiador, [$proveedor], ['estado' => 'FINALIZADA', 'fecha' => '2026-10-11']);
        $rutaQueAvanza = $this->crearRuta($acopiador, [$proveedor]);
        $sinCambios = $this->crearEntrega($acopiador);
        $queCambia = $this->crearEntrega($acopiador);
        // Fuera de la ventana inicial: en incremental igual llega si cambia.
        $antigua = $this->crearEntrega($acopiador, ['fecha' => '2026-01-05']);
        Sanctum::actingAs($administrador);

        Carbon::setTestNow('2026-10-12 08:00:01');
        $desde = urlencode(now()->format('Y-m-d\TH:i:sP'));

        $vacia = $this->getJson(self::RUTA.'?desde='.$desde);
        $vacia->assertOk();
        $vacia->assertJsonPath('ventana_desde_fecha', null);
        $vacia->assertJsonCount(0, 'entregas');
        $vacia->assertJsonCount(0, 'rutas');
        $vacia->assertJsonCount(0, 'centros_acopio');
        $vacia->assertJsonCount(0, 'analisis_calidad');
        // Los acopiadores viajan siempre completos.
        $vacia->assertJsonCount(1, 'acopiadores');

        Carbon::setTestNow('2026-10-12 08:00:02');
        $queCambia->forceFill(['estado_tipo' => 'Aceptada', 'volumen_planta_litros' => 24])->save();
        $antigua->forceFill(['volumen_planta_litros' => 20])->save();
        ParadaRuta::where('ruta_acopio_id', $rutaQueAvanza->id)->first()->forceFill(['estado_parada' => 'VISITADO'])->save();
        $analisis = $this->crearAnalisis($queCambia, $administrador);

        $incremental = $this->getJson(self::RUTA.'?desde='.$desde);
        $incremental->assertOk();
        $entregas = collect($incremental->json('entregas'))->keyBy('id');
        $this->assertEqualsCanonicalizing([$queCambia->id, $antigua->id], $entregas->keys()->all());
        $this->assertSame('ACEPTADA', $entregas[$queCambia->id]['estado_tipo']);
        $this->assertFalse($entregas->has($sinCambios->id));
        $rutas = collect($incremental->json('rutas'));
        $this->assertSame([$rutaQueAvanza->id], $rutas->pluck('id')->all());
        $this->assertSame('VISITADO', $rutas[0]['paradas'][0]['estado_parada']);
        $this->assertNotContains($rutaSinCambios->id, $rutas->pluck('id'));
        $this->assertSame([$analisis->id], collect($incremental->json('analisis_calidad'))->pluck('id')->all());
    }

    public function test_servidor_hasta_es_inclusivo_y_no_pierde_cambios_del_mismo_segundo(): void
    {
        Carbon::setTestNow('2026-10-12 08:00:00');
        $acopiador = $this->crearAcopiador();
        $entrega = $this->crearEntrega($acopiador);
        Sanctum::actingAs($this->crearAdministrador());

        $servidorHasta = $this->getJson(self::RUTA)->assertOk()->json('servidor_hasta');

        $entrega->forceFill(['estado_tipo' => 'Rechazada', 'estado_motivo_rechazo' => 'PH_FUERA_DE_RANGO'])->save();

        $segunda = $this->getJson(self::RUTA.'?desde='.urlencode($servidorHasta));
        $segunda->assertOk();
        $segunda->assertJsonPath('entregas.0.id', $entrega->id);
        $segunda->assertJsonPath('entregas.0.estado_tipo', 'RECHAZADA');
        $segunda->assertJsonPath('entregas.0.estado_motivo_rechazo', 'PH_FUERA_DE_RANGO');
    }

    public function test_un_acopiador_eliminado_deja_de_figurar_en_la_lista_completa(): void
    {
        $queda = $this->crearAcopiador();
        $seVa = $this->crearAcopiador();
        Sanctum::actingAs($this->crearAdministrador());
        $desde = urlencode($this->getJson(self::RUTA)->assertOk()->json('servidor_hasta'));

        $seVa->delete();

        $ids = collect($this->getJson(self::RUTA.'?desde='.$desde)->assertOk()->json('acopiadores'))->pluck('id');
        $this->assertSame([$queda->id], $ids->all());
    }
}
