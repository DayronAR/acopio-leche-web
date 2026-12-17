<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Infrastructure\Persistence\Eloquent\Acopiador;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio;
use App\Infrastructure\Persistence\Eloquent\Entrega;
use App\Infrastructure\Persistence\Eloquent\ParadaRuta;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use App\Infrastructure\Persistence\Eloquent\RutaAcopio;
use App\Infrastructure\Persistence\Eloquent\UbicacionProveedor;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Cubre el contrato de docs/api-contrato.md, Fase 4 (subida): PUT /api/v1/sync/entregas/{id} y
 * PUT /api/v1/sync/rutas/{id}/avance. Idempotencia, aislamiento por acopiador, estados que solo
 * decide oficina y errores con el envelope estándar (422 con `errors`).
 */
class SyncSubidaApiTest extends TestCase
{
    use RefreshDatabase;

    private function crearAcopiador(): Usuario
    {
        $centro = CentroAcopio::factory()->create();
        $acopiador = Acopiador::factory()->create(['centro_acopio_id' => $centro->id]);

        return Usuario::factory()->acopiador($acopiador)->create();
    }

    private function centroDe(Usuario $usuario): string
    {
        return Acopiador::find($usuario->acopiador_id)->centro_acopio_id;
    }

    /** @param list<Proveedor> $proveedores */
    private function crearRuta(Usuario $usuarioAcopiador, array $proveedores, string $estado = 'EN_CURSO'): RutaAcopio
    {
        $ruta = RutaAcopio::create([
            'id' => (string) Str::uuid(),
            'nombre' => 'Ruta de prueba',
            'acopiador_id' => $usuarioAcopiador->acopiador_id,
            'centro_sector_id' => $this->centroDe($usuarioAcopiador),
            'fecha' => now()->format('Y-m-d'),
            'estado' => $estado,
        ]);

        foreach (array_values($proveedores) as $indice => $proveedor) {
            ParadaRuta::create([
                'id' => (string) Str::uuid(),
                'ruta_acopio_id' => $ruta->id,
                'orden' => $indice + 1,
                'proveedor_id' => $proveedor->id,
                'estado_parada' => 'PENDIENTE',
                'ubicacion_proveedor_id' => UbicacionProveedor::where('proveedor_id', $proveedor->id)->where('actual', true)->first()?->id,
            ]);
        }

        return $ruta->fresh();
    }

    /** @return array<string, mixed> */
    private function cuerpoEntrega(Usuario $usuario, Proveedor $proveedor, array $cambios = []): array
    {
        return array_merge([
            'proveedor_id' => $proveedor->id,
            'acopiador_id' => $usuario->acopiador_id,
            'centro_acopio_id' => $this->centroDe($usuario),
            'fecha' => '2026-10-12',
            'turno' => 'MANANA',
            'volumen_litros' => '24.50',
            'cantidad_porongos' => 2,
            'volumen_planta_litros' => null,
            'estado_tipo' => 'PENDIENTE',
        ], $cambios);
    }

    private function estadoDeParada(RutaAcopio $ruta, Proveedor $proveedor): string
    {
        return ParadaRuta::where('ruta_acopio_id', $ruta->id)->where('proveedor_id', $proveedor->id)->first()->estado_parada->value;
    }

    // --- Entregas ---

    public function test_entrega_sin_token_responde_401(): void
    {
        $this->putJson('/api/v1/sync/entregas/'.Str::uuid(), [])->assertUnauthorized();
    }

    public function test_entrega_con_rol_distinto_a_acopiador_responde_403(): void
    {
        Sanctum::actingAs(Usuario::factory()->create());

        $this->putJson('/api/v1/sync/entregas/'.Str::uuid(), [])
            ->assertStatus(403)
            ->assertJson(['message' => 'Este endpoint solo está disponible para el rol ACOPIADOR.']);
    }

    public function test_entrega_nueva_pendiente_se_crea_aceptada_y_responde_con_ese_estado(): void
    {
        $usuario = $this->crearAcopiador();
        $proveedor = Proveedor::factory()->create();
        $this->crearRuta($usuario, [$proveedor]);
        $id = (string) Str::uuid();
        Sanctum::actingAs($usuario);

        $respuesta = $this->putJson("/api/v1/sync/entregas/{$id}", $this->cuerpoEntrega($usuario, $proveedor));

        $respuesta->assertOk()
            ->assertJsonPath('id', $id)
            ->assertJsonPath('estado_tipo', 'ACEPTADA')
            ->assertJsonPath('aplicada', true);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}-05:00$/', $respuesta->json('actualizado_en'));

        $entrega = Entrega::findOrFail($id);
        $this->assertSame($proveedor->id, $entrega->proveedor_id);
        $this->assertSame($usuario->acopiador_id, $entrega->acopiador_id);
        $this->assertSame('2026-10-12', $entrega->fecha->format('Y-m-d'));
        $this->assertSame('MANANA', $entrega->turno->value);
        $this->assertEquals(24.5, (float) $entrega->volumen_litros);
        $this->assertSame(2, (int) $entrega->cantidad_porongos);
        $this->assertSame('Aceptada', $entrega->estado_tipo);
    }

    public function test_reenviar_la_misma_entrega_no_la_duplica(): void
    {
        $usuario = $this->crearAcopiador();
        $proveedor = Proveedor::factory()->create();
        $this->crearRuta($usuario, [$proveedor]);
        $id = (string) Str::uuid();
        Sanctum::actingAs($usuario);

        $this->putJson("/api/v1/sync/entregas/{$id}", $this->cuerpoEntrega($usuario, $proveedor))->assertOk();
        $this->putJson("/api/v1/sync/entregas/{$id}", $this->cuerpoEntrega($usuario, $proveedor))->assertOk();

        $this->assertSame(1, Entrega::count());
    }

    public function test_reenviar_una_entrega_editada_actualiza_la_existente(): void
    {
        $usuario = $this->crearAcopiador();
        $proveedor = Proveedor::factory()->create();
        $this->crearRuta($usuario, [$proveedor]);
        $id = (string) Str::uuid();
        Sanctum::actingAs($usuario);

        $this->putJson("/api/v1/sync/entregas/{$id}", $this->cuerpoEntrega($usuario, $proveedor))->assertOk();
        $this->putJson("/api/v1/sync/entregas/{$id}", $this->cuerpoEntrega($usuario, $proveedor, [
            'estado_tipo' => 'RECHAZADA',
            'estado_motivo_rechazo' => 'DENSIDAD_FUERA_DE_RANGO',
            'volumen_planta_litros' => '23.00',
        ]))->assertOk()->assertJsonPath('estado_tipo', 'RECHAZADA')->assertJsonPath('aplicada', true);

        $entrega = Entrega::findOrFail($id);
        $this->assertSame(1, Entrega::count());
        $this->assertSame('Rechazada', $entrega->estado_tipo);
        $this->assertSame('DENSIDAD_FUERA_DE_RANGO', $entrega->estado_motivo_rechazo);
        $this->assertEquals(23.0, (float) $entrega->volumen_planta_litros);
    }

    public function test_entrega_no_recogida_y_cancelada_guardan_sus_datos_propios(): void
    {
        $usuario = $this->crearAcopiador();
        $proveedor = Proveedor::factory()->create();
        $this->crearRuta($usuario, [$proveedor]);
        Sanctum::actingAs($usuario);

        $noRecogida = (string) Str::uuid();
        $this->putJson("/api/v1/sync/entregas/{$noRecogida}", $this->cuerpoEntrega($usuario, $proveedor, [
            'volumen_litros' => '0',
            'cantidad_porongos' => 0,
            'estado_tipo' => 'NO_RECOGIDA',
            'estado_motivo_no_recogida' => '',
        ]))->assertOk();
        $this->assertSame('NoRecogida', Entrega::find($noRecogida)->estado_tipo);
        $this->assertSame('Visita sin acopio', Entrega::find($noRecogida)->estado_motivo_no_recogida);

        $cancelada = (string) Str::uuid();
        $this->putJson("/api/v1/sync/entregas/{$cancelada}", $this->cuerpoEntrega($usuario, $proveedor, [
            'estado_tipo' => 'CANCELADA',
            'estado_cancelacion_motivo' => 'Registrada por error',
            'estado_cancelacion_fecha_hora' => '2026-10-12T09:15:00-05:00',
        ]))->assertOk();

        $entrega = Entrega::find($cancelada);
        $this->assertSame('Cancelada', $entrega->estado_tipo);
        $this->assertSame('Registrada por error', $entrega->estado_cancelacion_motivo);
        // canceladaPor es siempre el usuario autenticado, nunca un id mandado por la app.
        $this->assertSame($usuario->id, $entrega->estado_cancelacion_por);
        $this->assertSame('2026-10-12 09:15:00', $entrega->estado_cancelacion_fecha_hora->format('Y-m-d H:i:s'));
    }

    public function test_una_segunda_entrega_del_mismo_productor_el_mismo_dia_responde_422(): void
    {
        $usuario = $this->crearAcopiador();
        $proveedor = Proveedor::factory()->create();
        $this->crearRuta($usuario, [$proveedor]);
        Sanctum::actingAs($usuario);

        $this->putJson('/api/v1/sync/entregas/'.Str::uuid(), $this->cuerpoEntrega($usuario, $proveedor))->assertOk();

        $this->putJson('/api/v1/sync/entregas/'.Str::uuid(), $this->cuerpoEntrega($usuario, $proveedor, ['turno' => 'TARDE']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['proveedor_id']);

        // Otro día sí se puede.
        $this->putJson('/api/v1/sync/entregas/'.Str::uuid(), $this->cuerpoEntrega($usuario, $proveedor, ['fecha' => '2026-10-13']))->assertOk();
        $this->assertSame(2, Entrega::where('proveedor_id', $proveedor->id)->count());
    }

    public function test_si_la_primera_entrega_del_dia_se_cancelo_se_puede_registrar_otra(): void
    {
        $usuario = $this->crearAcopiador();
        $proveedor = Proveedor::factory()->create();
        $this->crearRuta($usuario, [$proveedor]);
        Sanctum::actingAs($usuario);
        $primera = (string) Str::uuid();
        $this->putJson("/api/v1/sync/entregas/{$primera}", $this->cuerpoEntrega($usuario, $proveedor))->assertOk();

        $this->putJson("/api/v1/sync/entregas/{$primera}", $this->cuerpoEntrega($usuario, $proveedor, [
            'estado_tipo' => 'CANCELADA',
            'estado_cancelacion_motivo' => 'Proveedor equivocado',
            'estado_cancelacion_fecha_hora' => '2026-10-12T09:15:00-05:00',
        ]))->assertOk();

        $this->putJson('/api/v1/sync/entregas/'.Str::uuid(), $this->cuerpoEntrega($usuario, $proveedor))->assertOk();
        // Y reenviar la cancelada (o corregirla) sigue funcionando.
        $this->putJson("/api/v1/sync/entregas/{$primera}", $this->cuerpoEntrega($usuario, $proveedor, [
            'estado_tipo' => 'CANCELADA',
            'estado_cancelacion_motivo' => 'Proveedor equivocado',
            'estado_cancelacion_fecha_hora' => '2026-10-12T09:15:00-05:00',
        ]))->assertOk();
    }

    public function test_entrega_a_nombre_de_otro_acopiador_responde_422(): void
    {
        $usuario = $this->crearAcopiador();
        $otro = $this->crearAcopiador();
        $proveedor = Proveedor::factory()->create();
        $this->crearRuta($usuario, [$proveedor]);
        Sanctum::actingAs($usuario);

        $this->putJson('/api/v1/sync/entregas/'.Str::uuid(), $this->cuerpoEntrega($usuario, $proveedor, [
            'acopiador_id' => $otro->acopiador_id,
        ]))->assertStatus(422)->assertJsonValidationErrors(['acopiador_id']);

        $this->assertSame(0, Entrega::count());
    }

    public function test_entrega_de_un_proveedor_que_no_esta_en_ninguna_ruta_suya_responde_422(): void
    {
        $usuario = $this->crearAcopiador();
        $otro = $this->crearAcopiador();
        $proveedorAjeno = Proveedor::factory()->create();
        $this->crearRuta($otro, [$proveedorAjeno]);
        Sanctum::actingAs($usuario);

        $this->putJson('/api/v1/sync/entregas/'.Str::uuid(), $this->cuerpoEntrega($usuario, $proveedorAjeno))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['proveedor_id']);

        $this->assertSame(0, Entrega::count());
    }

    public function test_no_se_puede_pisar_la_entrega_de_otro_acopiador_reutilizando_su_id(): void
    {
        $duena = $this->crearAcopiador();
        $proveedorDeLaDuena = Proveedor::factory()->create();
        $this->crearRuta($duena, [$proveedorDeLaDuena]);
        $id = (string) Str::uuid();
        Sanctum::actingAs($duena);
        $this->putJson("/api/v1/sync/entregas/{$id}", $this->cuerpoEntrega($duena, $proveedorDeLaDuena))->assertOk();

        $intruso = $this->crearAcopiador();
        $proveedorDelIntruso = Proveedor::factory()->create();
        $this->crearRuta($intruso, [$proveedorDelIntruso]);
        Sanctum::actingAs($intruso);

        $this->putJson("/api/v1/sync/entregas/{$id}", $this->cuerpoEntrega($intruso, $proveedorDelIntruso, ['volumen_litros' => '999']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['id']);

        $this->assertSame($duena->acopiador_id, Entrega::find($id)->acopiador_id);
        $this->assertEquals(24.5, (float) Entrega::find($id)->volumen_litros);
    }

    public function test_entrega_con_datos_invalidos_responde_422_con_errors(): void
    {
        $usuario = $this->crearAcopiador();
        $proveedor = Proveedor::factory()->create();
        $this->crearRuta($usuario, [$proveedor]);
        Sanctum::actingAs($usuario);

        $this->putJson('/api/v1/sync/entregas/E-1728750000000', $this->cuerpoEntrega($usuario, $proveedor, [
            'centro_acopio_id' => (string) Str::uuid(),
            'fecha' => '12/10/2026',
            'turno' => 'NOCHE',
            'volumen_litros' => '-1',
            'estado_tipo' => 'LIQUIDADA',
        ]))->assertStatus(422)->assertJsonValidationErrors(['id', 'centro_acopio_id', 'fecha', 'turno', 'volumen_litros', 'estado_tipo']);

        $this->putJson('/api/v1/sync/entregas/'.Str::uuid(), $this->cuerpoEntrega($usuario, $proveedor, [
            'estado_tipo' => 'RECHAZADA',
        ]))->assertStatus(422)->assertJsonValidationErrors(['estado_motivo_rechazo']);

        $this->assertSame(0, Entrega::count());
    }

    public function test_una_entrega_ya_liquidada_en_oficina_no_se_modifica_y_responde_con_el_estado_del_servidor(): void
    {
        $usuario = $this->crearAcopiador();
        $proveedor = Proveedor::factory()->create();
        $this->crearRuta($usuario, [$proveedor]);
        $id = (string) Str::uuid();
        Sanctum::actingAs($usuario);
        $this->putJson("/api/v1/sync/entregas/{$id}", $this->cuerpoEntrega($usuario, $proveedor, ['estado_tipo' => 'ACEPTADA']))->assertOk();

        Entrega::whereKey($id)->update(['estado_tipo' => 'Liquidada', 'estado_liquidacion_id' => (string) Str::uuid()]);

        $this->putJson("/api/v1/sync/entregas/{$id}", $this->cuerpoEntrega($usuario, $proveedor, [
            'estado_tipo' => 'ACEPTADA',
            'volumen_litros' => '99.00',
        ]))->assertOk()->assertJsonPath('estado_tipo', 'LIQUIDADA')->assertJsonPath('aplicada', false);

        $this->assertSame('Liquidada', Entrega::find($id)->estado_tipo);
        $this->assertEquals(24.5, (float) Entrega::find($id)->volumen_litros);
    }

    public function test_un_analisis_de_campo_fuera_de_rango_rechaza_una_entrega_ya_aceptada_al_recibirla(): void
    {
        $usuario = $this->crearAcopiador();
        $proveedor = Proveedor::factory()->create();
        $this->crearRuta($usuario, [$proveedor]);
        $id = (string) Str::uuid();
        Sanctum::actingAs($usuario);
        $this->putJson("/api/v1/sync/entregas/{$id}", $this->cuerpoEntrega($usuario, $proveedor))
            ->assertOk()
            ->assertJsonPath('estado_tipo', 'ACEPTADA');

        $this->putJson("/api/v1/sync/entregas/{$id}", $this->cuerpoEntrega($usuario, $proveedor, [
            'estado_tipo' => 'RECHAZADA',
            'estado_motivo_rechazo' => 'DENSIDAD_FUERA_DE_RANGO',
        ]))
            ->assertOk()
            ->assertJsonPath('estado_tipo', 'RECHAZADA')
            ->assertJsonPath('aplicada', true);

        $this->assertSame('Rechazada', Entrega::find($id)->estado_tipo);
    }

    public function test_un_reintento_atrasado_como_pendiente_no_retrocede_una_entrega_ya_aceptada(): void
    {
        $usuario = $this->crearAcopiador();
        $proveedor = Proveedor::factory()->create();
        $this->crearRuta($usuario, [$proveedor]);
        $id = (string) Str::uuid();
        Sanctum::actingAs($usuario);
        $this->putJson("/api/v1/sync/entregas/{$id}", $this->cuerpoEntrega($usuario, $proveedor, ['estado_tipo' => 'ACEPTADA']))->assertOk();

        $this->putJson("/api/v1/sync/entregas/{$id}", $this->cuerpoEntrega($usuario, $proveedor))
            ->assertOk()
            ->assertJsonPath('estado_tipo', 'ACEPTADA')
            ->assertJsonPath('aplicada', false);

        $this->assertSame('Aceptada', Entrega::find($id)->estado_tipo);
    }

    // --- Avance de ruta (paradas + cierre) ---

    public function test_avance_sin_token_responde_401_y_con_otro_rol_403(): void
    {
        $this->putJson('/api/v1/sync/rutas/'.Str::uuid().'/avance', [])->assertUnauthorized();

        Sanctum::actingAs(Usuario::factory()->create());
        $this->putJson('/api/v1/sync/rutas/'.Str::uuid().'/avance', [])->assertStatus(403);
    }

    public function test_avance_marca_las_paradas_y_no_toca_las_que_no_se_reportan(): void
    {
        $usuario = $this->crearAcopiador();
        [$visitado, $omitido, $pendiente] = Proveedor::factory()->count(3)->create()->all();
        $ruta = $this->crearRuta($usuario, [$visitado, $omitido, $pendiente]);
        Sanctum::actingAs($usuario);

        $respuesta = $this->putJson("/api/v1/sync/rutas/{$ruta->id}/avance", [
            'paradas' => [
                ['proveedor_id' => $visitado->id, 'estado_parada' => 'VISITADO'],
                ['proveedor_id' => $omitido->id, 'estado_parada' => 'OMITIDO'],
            ],
            'cierre' => null,
        ]);

        $respuesta->assertOk()
            ->assertJsonPath('id', $ruta->id)
            ->assertJsonPath('estado', 'EN_CURSO')
            ->assertJsonPath('fecha_hora_cierre', null)
            ->assertJsonPath('proveedores_ignorados', []);
        $this->assertCount(3, $respuesta->json('paradas'));
        $this->assertSame('VISITADO', $this->estadoDeParada($ruta, $visitado));
        $this->assertSame('OMITIDO', $this->estadoDeParada($ruta, $omitido));
        $this->assertSame('PENDIENTE', $this->estadoDeParada($ruta, $pendiente));
    }

    public function test_una_parada_ya_visitada_no_retrocede_a_pendiente(): void
    {
        $usuario = $this->crearAcopiador();
        $proveedor = Proveedor::factory()->create();
        $ruta = $this->crearRuta($usuario, [$proveedor]);
        Sanctum::actingAs($usuario);
        $this->putJson("/api/v1/sync/rutas/{$ruta->id}/avance", [
            'paradas' => [['proveedor_id' => $proveedor->id, 'estado_parada' => 'VISITADO']],
        ])->assertOk();

        $this->putJson("/api/v1/sync/rutas/{$ruta->id}/avance", [
            'paradas' => [['proveedor_id' => $proveedor->id, 'estado_parada' => 'PENDIENTE']],
        ])->assertOk();

        $this->assertSame('VISITADO', $this->estadoDeParada($ruta, $proveedor));
    }

    public function test_reenviar_el_mismo_avance_no_cambia_nada_ni_provoca_otra_bajada(): void
    {
        Carbon::setTestNow('2026-10-12 08:00:00');
        $usuario = $this->crearAcopiador();
        $proveedor = Proveedor::factory()->create();
        $ruta = $this->crearRuta($usuario, [$proveedor]);
        Sanctum::actingAs($usuario);
        $cuerpo = ['paradas' => [['proveedor_id' => $proveedor->id, 'estado_parada' => 'VISITADO']]];

        Carbon::setTestNow('2026-10-12 08:05:00');
        $this->putJson("/api/v1/sync/rutas/{$ruta->id}/avance", $cuerpo)->assertOk();

        Carbon::setTestNow('2026-10-12 08:10:00');
        $this->putJson("/api/v1/sync/rutas/{$ruta->id}/avance", $cuerpo)->assertOk();

        $this->assertSame('2026-10-12 08:05:00', $ruta->fresh()->updated_at->format('Y-m-d H:i:s'));
        $this->getJson('/api/v1/sync/bajada?desde='.urlencode('2026-10-12T08:06:00-05:00'))
            ->assertOk()
            ->assertJsonPath('rutas', []);

        Carbon::setTestNow();
    }

    public function test_el_avance_subido_vuelve_en_la_siguiente_bajada(): void
    {
        $usuario = $this->crearAcopiador();
        $proveedor = Proveedor::factory()->create();
        $ruta = $this->crearRuta($usuario, [$proveedor]);
        Sanctum::actingAs($usuario);

        $this->putJson("/api/v1/sync/rutas/{$ruta->id}/avance", [
            'paradas' => [['proveedor_id' => $proveedor->id, 'estado_parada' => 'VISITADO']],
        ])->assertOk();

        $this->getJson('/api/v1/sync/bajada')
            ->assertOk()
            ->assertJsonPath('rutas.0.paradas.0.estado_parada', 'VISITADO')
            ->assertJsonPath('rutas.0.paradas.0.proveedor_id', $proveedor->id);
        // El reemplazo de paradas del repositorio conserva la ubicación congelada de la parada.
        $this->assertNotNull(ParadaRuta::where('ruta_acopio_id', $ruta->id)->first()->ubicacion_proveedor_id);
    }

    public function test_un_proveedor_que_ya_no_es_parada_de_la_ruta_se_ignora_sin_fallar(): void
    {
        $usuario = $this->crearAcopiador();
        $enRuta = Proveedor::factory()->create();
        $fueraDeRuta = Proveedor::factory()->create();
        $ruta = $this->crearRuta($usuario, [$enRuta]);
        Sanctum::actingAs($usuario);

        $this->putJson("/api/v1/sync/rutas/{$ruta->id}/avance", [
            'paradas' => [
                ['proveedor_id' => $enRuta->id, 'estado_parada' => 'VISITADO'],
                ['proveedor_id' => $fueraDeRuta->id, 'estado_parada' => 'VISITADO'],
            ],
        ])->assertOk()->assertJsonPath('proveedores_ignorados', [$fueraDeRuta->id]);

        $this->assertSame('VISITADO', $this->estadoDeParada($ruta, $enRuta));
        $this->assertSame(1, ParadaRuta::where('ruta_acopio_id', $ruta->id)->count());
    }

    public function test_cierre_finaliza_la_ruta_con_volumen_y_fecha_en_hora_de_lima(): void
    {
        $usuario = $this->crearAcopiador();
        $proveedor = Proveedor::factory()->create();
        $ruta = $this->crearRuta($usuario, [$proveedor]);
        Sanctum::actingAs($usuario);

        $respuesta = $this->putJson("/api/v1/sync/rutas/{$ruta->id}/avance", [
            'paradas' => [['proveedor_id' => $proveedor->id, 'estado_parada' => 'VISITADO']],
            // 16:40 UTC = 11:40 en Lima: el servidor guarda y responde en su zona, venga como venga.
            'cierre' => ['volumen_descargado_litros' => '182.50', 'fecha_hora_cierre' => '2026-10-12T16:40:00+00:00'],
        ]);

        $respuesta->assertOk()
            ->assertJsonPath('estado', 'FINALIZADA')
            ->assertJsonPath('volumen_descargado_litros', '182.50')
            ->assertJsonPath('fecha_hora_cierre', '2026-10-12T11:40:00-05:00');

        $guardada = $ruta->fresh();
        $this->assertSame('FINALIZADA', $guardada->estado->value);
        $this->assertEquals(182.5, (float) $guardada->volumen_descargado_litros);
        $this->assertSame('2026-10-12 11:40:00', $guardada->fecha_hora_cierre->format('Y-m-d H:i:s'));
        $this->assertSame('VISITADO', $this->estadoDeParada($ruta, $proveedor));

        // Cerrada la ruta, el acopiador queda libre: deja de figurar como ruta vigente.
        $this->getJson('/api/v1/sync/bajada')->assertOk()->assertJsonPath('rutas_en_curso_ids', []);
    }

    public function test_reenviar_el_cierre_conserva_el_primero(): void
    {
        $usuario = $this->crearAcopiador();
        $proveedor = Proveedor::factory()->create();
        $ruta = $this->crearRuta($usuario, [$proveedor]);
        Sanctum::actingAs($usuario);
        $this->putJson("/api/v1/sync/rutas/{$ruta->id}/avance", [
            'paradas' => [],
            'cierre' => ['volumen_descargado_litros' => '182.50', 'fecha_hora_cierre' => '2026-10-12T11:40:00-05:00'],
        ])->assertOk();

        $this->putJson("/api/v1/sync/rutas/{$ruta->id}/avance", [
            'paradas' => [],
            'cierre' => ['volumen_descargado_litros' => '999.00', 'fecha_hora_cierre' => '2026-10-12T18:00:00-05:00'],
        ])->assertOk()->assertJsonPath('volumen_descargado_litros', '182.50');

        $this->assertSame('2026-10-12 11:40:00', $ruta->fresh()->fecha_hora_cierre->format('Y-m-d H:i:s'));
    }

    public function test_avance_de_una_ruta_ajena_o_inexistente_responde_422(): void
    {
        $usuario = $this->crearAcopiador();
        $otro = $this->crearAcopiador();
        $proveedor = Proveedor::factory()->create();
        $rutaAjena = $this->crearRuta($otro, [$proveedor]);
        Sanctum::actingAs($usuario);
        $cuerpo = ['paradas' => [['proveedor_id' => $proveedor->id, 'estado_parada' => 'VISITADO']]];

        $this->putJson("/api/v1/sync/rutas/{$rutaAjena->id}/avance", $cuerpo)
            ->assertStatus(422)->assertJsonValidationErrors(['ruta_id']);
        $this->putJson('/api/v1/sync/rutas/'.Str::uuid().'/avance', $cuerpo)
            ->assertStatus(422)->assertJsonValidationErrors(['ruta_id']);
        $this->putJson('/api/v1/sync/rutas/R-2026-01/avance', $cuerpo)
            ->assertStatus(422)->assertJsonValidationErrors(['ruta_id']);

        $this->assertSame('PENDIENTE', $this->estadoDeParada($rutaAjena, $proveedor));
    }

    public function test_avance_con_datos_invalidos_responde_422_con_errors(): void
    {
        $usuario = $this->crearAcopiador();
        $proveedor = Proveedor::factory()->create();
        $ruta = $this->crearRuta($usuario, [$proveedor]);
        Sanctum::actingAs($usuario);

        $this->putJson("/api/v1/sync/rutas/{$ruta->id}/avance", [
            'paradas' => [['proveedor_id' => $proveedor->id, 'estado_parada' => 'RECOGIDO']],
            'cierre' => ['volumen_descargado_litros' => '-5'],
        ])->assertStatus(422)->assertJsonValidationErrors([
            'paradas.0.estado_parada',
            'cierre.volumen_descargado_litros',
            'cierre.fecha_hora_cierre',
        ]);

        $this->putJson("/api/v1/sync/rutas/{$ruta->id}/avance", [])
            ->assertStatus(422)->assertJsonValidationErrors(['paradas']);

        $this->assertSame('EN_CURSO', $ruta->fresh()->estado->value);
    }
}
