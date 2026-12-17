<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Infrastructure\Persistence\Eloquent\Acopiador;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio;
use App\Infrastructure\Persistence\Eloquent\Entrega;
use App\Infrastructure\Persistence\Eloquent\ParadaRuta;
use App\Infrastructure\Persistence\Eloquent\PrecioTemporada;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use App\Infrastructure\Persistence\Eloquent\RangoCalidad;
use App\Infrastructure\Persistence\Eloquent\RutaAcopio;
use App\Infrastructure\Persistence\Eloquent\UbicacionProveedor;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Cubre el contrato exacto de docs/api-contrato.md para GET /api/v1/sync/bajada: aislamiento
 * estricto por acopiador, bajada completa vs. incremental, baja lógica marcada (no omitida) y
 * `servidor_hasta` inclusivo (sin pérdida de cambios en el mismo segundo).
 */
class SyncBajadaApiTest extends TestCase
{
    use RefreshDatabase;

    private function crearAcopiador(): Usuario
    {
        $centro = CentroAcopio::factory()->create();
        $acopiador = Acopiador::factory()->create(['centro_acopio_id' => $centro->id]);

        return Usuario::factory()->acopiador($acopiador)->create();
    }

    /** @param list<Proveedor> $proveedores */
    private function crearRuta(Usuario $usuarioAcopiador, array $proveedores, string $estado = 'EN_CURSO'): RutaAcopio
    {
        $ruta = RutaAcopio::create([
            'id' => (string) Str::uuid(),
            'nombre' => 'Ruta de prueba',
            'acopiador_id' => $usuarioAcopiador->acopiador_id,
            'centro_sector_id' => Acopiador::find($usuarioAcopiador->acopiador_id)->centro_acopio_id,
            'fecha' => now()->format('Y-m-d'),
            'estado' => $estado,
        ]);

        foreach (array_values($proveedores) as $indice => $proveedor) {
            $ubicacion = UbicacionProveedor::where('proveedor_id', $proveedor->id)->where('actual', true)->first();

            ParadaRuta::create([
                'id' => (string) Str::uuid(),
                'ruta_acopio_id' => $ruta->id,
                'orden' => $indice + 1,
                'proveedor_id' => $proveedor->id,
                'estado_parada' => 'PENDIENTE',
                'ubicacion_proveedor_id' => $ubicacion?->id,
            ]);
        }

        return $ruta->fresh();
    }

    public function test_sin_token_responde_401(): void
    {
        $this->getJson('/api/v1/sync/bajada')->assertUnauthorized();
    }

    public function test_rol_distinto_a_acopiador_responde_403(): void
    {
        $administrador = Usuario::factory()->create();
        Sanctum::actingAs($administrador);

        $respuesta = $this->getJson('/api/v1/sync/bajada');

        $respuesta->assertStatus(403);
        $respuesta->assertJson(['message' => 'Este endpoint solo está disponible para el rol ACOPIADOR.']);
    }

    public function test_desde_con_formato_invalido_responde_422(): void
    {
        $usuarioAcopiador = $this->crearAcopiador();
        Sanctum::actingAs($usuarioAcopiador);

        $respuesta = $this->getJson('/api/v1/sync/bajada?desde=no-es-una-fecha');

        $respuesta->assertStatus(422);
        $respuesta->assertJsonValidationErrors(['desde']);
    }

    public function test_primera_sincronizacion_trae_rutas_en_curso_con_paradas_y_ubicacion(): void
    {
        $usuarioAcopiador = $this->crearAcopiador();
        $proveedor = Proveedor::factory()->create();
        $ruta = $this->crearRuta($usuarioAcopiador, [$proveedor]);

        Sanctum::actingAs($usuarioAcopiador);

        $respuesta = $this->getJson('/api/v1/sync/bajada');

        $respuesta->assertOk();
        $respuesta->assertJsonStructure([
            'servidor_hasta',
            'rutas' => [['id', 'nombre', 'acopiador_id', 'centro_sector_id', 'fecha', 'estado',
                'volumen_descargado_litros', 'fecha_hora_cierre', 'actualizado_en',
                'paradas' => [['id', 'orden', 'proveedor_id', 'estado_parada', 'ubicacion' => [
                    'id', 'nombre', 'latitud', 'longitud', 'referencia',
                ]]],
            ]],
            'proveedores',
            'centros_acopio',
            'precios_temporada',
            'rangos_calidad',
        ]);

        $respuesta->assertJsonPath('rutas.0.id', $ruta->id);
        $respuesta->assertJsonPath('rutas.0.estado', 'EN_CURSO');
        $respuesta->assertJsonPath('rutas.0.paradas.0.proveedor_id', $proveedor->id);
        $this->assertNotNull($respuesta->json('rutas.0.paradas.0.ubicacion.id'));
        $this->assertIsString($respuesta->json('rutas.0.paradas.0.ubicacion.latitud'));

        $idsProveedores = collect($respuesta->json('proveedores'))->pluck('id');
        $this->assertTrue($idsProveedores->contains($proveedor->id));
    }

    public function test_primera_sincronizacion_no_trae_rutas_finalizadas(): void
    {
        $usuarioAcopiador = $this->crearAcopiador();
        $proveedor = Proveedor::factory()->create();
        $this->crearRuta($usuarioAcopiador, [$proveedor], estado: 'FINALIZADA');

        Sanctum::actingAs($usuarioAcopiador);

        $respuesta = $this->getJson('/api/v1/sync/bajada');

        $respuesta->assertOk();
        $this->assertCount(0, $respuesta->json('rutas'));
    }

    public function test_acopiador_no_recibe_rutas_ni_proveedores_de_otro_acopiador(): void
    {
        $acopiadorA = $this->crearAcopiador();
        $proveedorA = Proveedor::factory()->create(['nombre' => 'Proveedor de A']);
        $this->crearRuta($acopiadorA, [$proveedorA]);

        $acopiadorB = $this->crearAcopiador();
        $proveedorB = Proveedor::factory()->create(['nombre' => 'Proveedor de B']);
        $this->crearRuta($acopiadorB, [$proveedorB]);

        Sanctum::actingAs($acopiadorA);
        $respuesta = $this->getJson('/api/v1/sync/bajada');

        $respuesta->assertOk();
        $this->assertCount(1, $respuesta->json('rutas'));
        $this->assertSame($acopiadorA->acopiador_id, $respuesta->json('rutas.0.acopiador_id'));

        $idsProveedores = collect($respuesta->json('proveedores'))->pluck('id');
        $this->assertTrue($idsProveedores->contains($proveedorA->id));
        $this->assertFalse($idsProveedores->contains($proveedorB->id));
    }

    public function test_rutas_en_curso_ids_delata_una_ruta_eliminada_o_reasignada_aunque_la_bajada_sea_incremental(): void
    {
        $usuario = $this->crearAcopiador();
        $otro = $this->crearAcopiador();
        $proveedor = Proveedor::factory()->create();
        $ruta = $this->crearRuta($usuario, [$proveedor]);
        Sanctum::actingAs($usuario);

        $this->getJson('/api/v1/sync/bajada')
            ->assertOk()
            ->assertJsonPath('acopiador_id', $usuario->acopiador_id)
            ->assertJsonPath('rutas_en_curso_ids', [$ruta->id]);

        $ruta->update(['acopiador_id' => $otro->acopiador_id]);
        $desde = now()->addMinute()->format('Y-m-d\TH:i:sP');

        $this->getJson('/api/v1/sync/bajada?desde='.urlencode($desde))
            ->assertOk()
            ->assertJsonPath('rutas', [])
            ->assertJsonPath('rutas_en_curso_ids', []);
    }

    public function test_centros_precios_y_rangos_son_catalogos_globales(): void
    {
        $usuarioAcopiador = $this->crearAcopiador();
        CentroAcopio::factory()->create(); // sin relación con ninguna ruta del acopiador
        PrecioTemporada::factory()->create();
        RangoCalidad::create([
            'id' => (string) Str::uuid(),
            'parametro' => 'DENSIDAD',
            'rango_min' => 1.028,
            'rango_max' => 1.034,
        ]);

        Sanctum::actingAs($usuarioAcopiador);
        $respuesta = $this->getJson('/api/v1/sync/bajada');

        $respuesta->assertOk();
        // El propio centro del acopiador + el creado arriba (sin relación) = 2.
        $this->assertGreaterThanOrEqual(2, count($respuesta->json('centros_acopio')));
        $this->assertCount(1, $respuesta->json('precios_temporada'));
        $this->assertCount(1, $respuesta->json('rangos_calidad'));
    }

    public function test_bajada_incremental_solo_devuelve_lo_modificado_despues_de_desde(): void
    {
        $usuarioAcopiador = $this->crearAcopiador();
        Carbon::setTestNow('2026-01-01 10:00:00');
        $proveedorSinCambios = Proveedor::factory()->create(['nombre' => 'Sin cambios']);
        $proveedorModificado = Proveedor::factory()->create(['nombre' => 'Con cambios']);
        $ruta = $this->crearRuta($usuarioAcopiador, [$proveedorSinCambios, $proveedorModificado]);

        Sanctum::actingAs($usuarioAcopiador);
        Carbon::setTestNow('2026-01-01 10:00:01');
        $desde = now()->format('Y-m-d\TH:i:sP');

        // La ruta y ambos proveedores existían ANTES de "desde": nada debería volver.
        $respuestaVacia = $this->getJson('/api/v1/sync/bajada?desde='.urlencode($desde));
        $respuestaVacia->assertOk();
        $this->assertCount(0, $respuestaVacia->json('rutas'));
        $this->assertCount(0, $respuestaVacia->json('proveedores'));

        // Solo se modifica un proveedor, la ruta en sí no cambia. Un segundo después de "desde".
        Carbon::setTestNow('2026-01-01 10:00:02');
        $proveedorModificado->update(['telefono' => '999888777']);

        $respuestaIncremental = $this->getJson('/api/v1/sync/bajada?desde='.urlencode($desde));
        $respuestaIncremental->assertOk();
        $this->assertCount(0, $respuestaIncremental->json('rutas'));

        $idsProveedores = collect($respuestaIncremental->json('proveedores'))->pluck('id');
        $this->assertTrue($idsProveedores->contains($proveedorModificado->id));
        $this->assertFalse($idsProveedores->contains($proveedorSinCambios->id));

        Carbon::setTestNow();
    }

    public function test_ruta_sin_cambios_propios_pero_con_paradas_modificadas_se_detecta(): void
    {
        Carbon::setTestNow('2026-01-01 10:00:00');
        $usuarioAcopiador = $this->crearAcopiador();
        $proveedor = Proveedor::factory()->create();
        $ruta = $this->crearRuta($usuarioAcopiador, [$proveedor]);

        Sanctum::actingAs($usuarioAcopiador);
        Carbon::setTestNow('2026-01-01 10:00:01');
        $desde = now()->format('Y-m-d\TH:i:sP');

        Carbon::setTestNow('2026-01-01 10:00:02');
        // Re-guardar la ruta con exactamente los mismos datos (mismo patrón que
        // RutaAcopioRepositorioEloquent::guardar(): reemplaza todas las paradas).
        ParadaRuta::where('ruta_acopio_id', $ruta->id)->delete();
        ParadaRuta::create([
            'id' => (string) Str::uuid(),
            'ruta_acopio_id' => $ruta->id,
            'orden' => 1,
            'proveedor_id' => $proveedor->id,
            'estado_parada' => 'VISITADO',
            'ubicacion_proveedor_id' => null,
        ]);

        $respuesta = $this->getJson('/api/v1/sync/bajada?desde='.urlencode($desde));

        $respuesta->assertOk();
        $this->assertCount(1, $respuesta->json('rutas'));
        $respuesta->assertJsonPath('rutas.0.paradas.0.estado_parada', 'VISITADO');

        Carbon::setTestNow();
    }

    public function test_proveedor_dado_de_baja_por_soft_delete_llega_marcado_como_inactivo(): void
    {
        $usuarioAcopiador = $this->crearAcopiador();
        $proveedor = Proveedor::factory()->create(['activo' => true]);
        $this->crearRuta($usuarioAcopiador, [$proveedor]);
        $proveedor->delete();

        Sanctum::actingAs($usuarioAcopiador);
        $respuesta = $this->getJson('/api/v1/sync/bajada');

        $respuesta->assertOk();
        $porId = collect($respuesta->json('proveedores'))->keyBy('id');
        $this->assertArrayHasKey($proveedor->id, $porId->all());
        $this->assertFalse($porId[$proveedor->id]['activo']);
    }

    public function test_proveedor_dado_de_baja_de_negocio_llega_marcado_como_inactivo(): void
    {
        $usuarioAcopiador = $this->crearAcopiador();
        $proveedor = Proveedor::factory()->create(['activo' => true]);
        $this->crearRuta($usuarioAcopiador, [$proveedor]);
        $proveedor->update(['activo' => false]);

        Sanctum::actingAs($usuarioAcopiador);
        $respuesta = $this->getJson('/api/v1/sync/bajada');

        $respuesta->assertOk();
        $porId = collect($respuesta->json('proveedores'))->keyBy('id');
        $this->assertFalse($porId[$proveedor->id]['activo']);
    }

    public function test_servidor_hasta_es_inclusivo_y_no_pierde_cambios_del_mismo_segundo(): void
    {
        Carbon::setTestNow('2026-01-01 10:00:00');

        $usuarioAcopiador = $this->crearAcopiador();
        $centroExtra = CentroAcopio::factory()->create(['nombre' => 'Centro original']);

        Sanctum::actingAs($usuarioAcopiador);

        $primera = $this->getJson('/api/v1/sync/bajada');
        $primera->assertOk();
        $servidorHasta = $primera->json('servidor_hasta');
        $this->assertNotEmpty($servidorHasta);

        // Un cambio que llega EXACTAMENTE en el mismo segundo que servidor_hasta (el reloj no
        // avanzó, seguimos congelados en la misma hora).
        Carbon::setTestNow(Carbon::parse($servidorHasta));
        $centroExtra->update(['nombre' => 'Centro renombrado en el mismo segundo']);
        $this->assertSame($servidorHasta, $centroExtra->fresh()->updated_at->format('Y-m-d\TH:i:sP'));

        $segunda = $this->getJson('/api/v1/sync/bajada?desde='.urlencode($servidorHasta));
        $segunda->assertOk();

        $idsCentros = collect($segunda->json('centros_acopio'))->pluck('id');
        $this->assertTrue($idsCentros->contains($centroExtra->id));

        Carbon::setTestNow();
    }

    public function test_trae_las_entregas_de_hoy_y_ayer_de_sus_productores_para_un_celular_nuevo(): void
    {
        $usuario = $this->crearAcopiador();
        $suyo = Proveedor::factory()->create();
        $ajeno = Proveedor::factory()->create();
        $this->crearRuta($usuario, [$suyo]);
        $centro = CentroAcopio::factory()->create();
        $crear = function (Proveedor $p, string $fecha) use ($centro): string {
            $e = new Entrega;
            $e->forceFill([
                'id' => (string) Str::uuid(), 'proveedor_id' => $p->id, 'centro_acopio_id' => $centro->id,
                'fecha' => $fecha, 'turno' => 'MANANA', 'volumen_litros' => 20, 'cantidad_porongos' => 1, 'estado_tipo' => 'Aceptada',
            ])->save();

            return $e->id;
        };
        $deHoy = $crear($suyo, now()->format('Y-m-d'));
        $crear($suyo, now()->subDays(5)->format('Y-m-d'));
        $crear($ajeno, now()->format('Y-m-d'));
        Sanctum::actingAs($usuario);

        $this->getJson('/api/v1/sync/bajada')
            ->assertOk()
            ->assertJsonCount(1, 'entregas')
            ->assertJsonPath('entregas.0.id', $deHoy);
    }
}
