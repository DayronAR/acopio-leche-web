<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Application\Liquidaciones\GenerarLiquidacionSemanal;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio;
use App\Infrastructure\Persistence\Eloquent\Entrega;
use App\Infrastructure\Persistence\Eloquent\Liquidacion;
use App\Infrastructure\Persistence\Eloquent\PagoEntrega;
use App\Infrastructure\Persistence\Eloquent\PrecioTemporada;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use App\Infrastructure\Persistence\Eloquent\Reclamo;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Livewire\Reclamos\Index as ReclamosIndex;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Cubre docs/api-contrato.md, Fase 9: el productor sube reclamos (idempotentes, con foto
 * opcional, solo sobre lo suyo) y el ADMINISTRADOR los resuelve; aceptar uno de litros corrige
 * la entrega y recalcula la liquidación si todavía no se pagó.
 */
class ReclamosApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function crearProductor(): Usuario
    {
        return Usuario::factory()->productor(Proveedor::factory()->create())->create();
    }

    private function crearEntrega(string $proveedorId, array $cambios = []): Entrega
    {
        $entrega = new Entrega;
        $entrega->forceFill(array_merge([
            'id' => (string) Str::uuid(),
            'proveedor_id' => $proveedorId,
            'acopiador_id' => null,
            'centro_acopio_id' => CentroAcopio::factory()->create()->id,
            'fecha' => now()->format('Y-m-d'),
            'turno' => 'MANANA',
            'volumen_litros' => 20,
            'cantidad_porongos' => 2,
            'estado_tipo' => 'Aceptada',
        ], $cambios))->save();

        return $entrega->fresh();
    }

    /** @return array<string, mixed> */
    private function cuerpoLitros(string $entregaId, float $litros = 30): array
    {
        return [
            'tipo' => 'LITROS',
            'entrega_id' => $entregaId,
            'litros_reclamados' => $litros,
            'justificacion' => 'Entregué 30 litros, el acopiador anotó 20.',
            'fecha' => now()->format('Y-m-d\TH:i:sP'),
        ];
    }

    public function test_solo_el_productor_puede_subir_reclamos(): void
    {
        Sanctum::actingAs(Usuario::factory()->create());

        $this->postJson('/api/v1/sync/reclamos/'.Str::uuid(), [])->assertForbidden();
    }

    public function test_sube_un_reclamo_de_litros_con_foto_y_reenviarlo_no_lo_duplica(): void
    {
        $productor = $this->crearProductor();
        Sanctum::actingAs($productor);
        $entrega = $this->crearEntrega($productor->proveedor_id);
        $id = (string) Str::uuid();

        $this->post("/api/v1/sync/reclamos/{$id}", $this->cuerpoLitros($entrega->id) + [
            'foto' => UploadedFile::fake()->image('ticket.jpg'),
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('aplicado', true)
            ->assertJsonPath('reclamo.estado', 'PENDIENTE')
            ->assertJsonPath('reclamo.litros_registrados', '20.00')
            ->assertJsonPath('reclamo.litros_reclamados', '30.00')
            ->assertJsonPath('reclamo.tiene_foto', true);

        Storage::disk('local')->assertExists(Reclamo::find($id)->foto_ruta);

        $this->postJson("/api/v1/sync/reclamos/{$id}", $this->cuerpoLitros($entrega->id))
            ->assertOk()
            ->assertJsonPath('aplicado', false);

        $this->assertSame(1, Reclamo::count());
    }

    public function test_no_puede_reclamar_sobre_la_entrega_de_otro_productor(): void
    {
        Sanctum::actingAs($this->crearProductor());
        $ajena = $this->crearEntrega(Proveedor::factory()->create()->id);

        $this->postJson('/api/v1/sync/reclamos/'.Str::uuid(), $this->cuerpoLitros($ajena->id))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('entrega_id');
    }

    public function test_no_admite_dos_reclamos_pendientes_sobre_la_misma_entrega(): void
    {
        $productor = $this->crearProductor();
        Sanctum::actingAs($productor);
        $entrega = $this->crearEntrega($productor->proveedor_id);

        $this->postJson('/api/v1/sync/reclamos/'.Str::uuid(), $this->cuerpoLitros($entrega->id))->assertOk();
        $this->postJson('/api/v1/sync/reclamos/'.Str::uuid(), $this->cuerpoLitros($entrega->id, 28))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('entrega_id');
    }

    public function test_reclamo_de_pago_va_sobre_una_liquidacion_propia(): void
    {
        $productor = $this->crearProductor();
        Sanctum::actingAs($productor);
        PrecioTemporada::factory()->create();
        $this->crearEntrega($productor->proveedor_id);
        $liquidacion = app(GenerarLiquidacionSemanal::class)->ejecutar(
            $productor->proveedor_id,
            Carbon::now()->startOfWeek(Carbon::THURSDAY)->toDateTimeImmutable(),
        );

        $this->postJson('/api/v1/sync/reclamos/'.Str::uuid(), [
            'tipo' => 'PAGO',
            'liquidacion_id' => $liquidacion->id,
            'justificacion' => 'No me llegó el pago del viernes.',
            'fecha' => now()->format('Y-m-d\TH:i:sP'),
        ])
            ->assertOk()
            ->assertJsonPath('reclamo.tipo', 'PAGO')
            ->assertJsonPath('reclamo.liquidacion_id', $liquidacion->id)
            ->assertJsonPath('reclamo.entrega_id', null);
    }

    public function test_aceptar_un_reclamo_de_litros_corrige_la_entrega_y_recalcula_la_liquidacion(): void
    {
        $productor = $this->crearProductor();
        PrecioTemporada::factory()->create(['precio_por_litro' => 2.00]);
        $entrega = $this->crearEntrega($productor->proveedor_id);
        $semana = Carbon::now()->startOfWeek(Carbon::THURSDAY)->toDateTimeImmutable();
        $liquidacion = app(GenerarLiquidacionSemanal::class)->ejecutar($productor->proveedor_id, $semana);
        $this->assertEquals(40.0, (float) Liquidacion::find($liquidacion->id)->monto_bruto);

        Sanctum::actingAs($productor);
        $id = (string) Str::uuid();
        $this->postJson("/api/v1/sync/reclamos/{$id}", $this->cuerpoLitros($entrega->id))->assertOk();

        Sanctum::actingAs(Usuario::factory()->create());
        $this->postJson("/api/v1/reclamos/{$id}/resolver", ['decision' => 'ACEPTAR', 'respuesta' => 'Revisamos el ticket, tienes razón.'])
            ->assertOk()
            ->assertJsonPath('reclamo.estado', 'ACEPTADO')
            ->assertJsonPath('reclamo.respuesta', 'Revisamos el ticket, tienes razón.');

        $this->assertEquals(30.0, (float) $entrega->fresh()->volumen_litros);
        $this->assertEquals(60.0, (float) Liquidacion::find($liquidacion->id)->monto_bruto);

        $this->postJson("/api/v1/reclamos/{$id}/resolver", ['decision' => 'RECHAZAR', 'respuesta' => 'otra vez'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reclamo');
    }

    public function test_si_la_liquidacion_ya_se_pago_corrige_la_entrega_pero_no_toca_la_liquidacion(): void
    {
        $productor = $this->crearProductor();
        PrecioTemporada::factory()->create(['precio_por_litro' => 2.00]);
        $entrega = $this->crearEntrega($productor->proveedor_id);
        $liquidacion = app(GenerarLiquidacionSemanal::class)->ejecutar(
            $productor->proveedor_id,
            Carbon::now()->startOfWeek(Carbon::THURSDAY)->toDateTimeImmutable(),
        );
        $pago = new PagoEntrega;
        $pago->forceFill([
            'id' => (string) Str::uuid(),
            'liquidacion_id' => $liquidacion->id,
            'proveedor_id' => $productor->proveedor_id,
            'monto' => 40,
            'fecha_hora' => now(),
            'encargado_id' => Usuario::factory()->create()->id,
        ])->save();

        Sanctum::actingAs($productor);
        $id = (string) Str::uuid();
        $this->postJson("/api/v1/sync/reclamos/{$id}", $this->cuerpoLitros($entrega->id))->assertOk();

        Sanctum::actingAs(Usuario::factory()->create());
        $this->postJson("/api/v1/reclamos/{$id}/resolver", ['decision' => 'ACEPTAR', 'respuesta' => 'Corregido.'])
            ->assertOk()
            ->assertJsonPath('resumen', 'Entrega corregida a 30.00 L, pero la liquidación de esa semana ya se pagó: la diferencia hay que ajustarla a mano.');

        $this->assertEquals(30.0, (float) $entrega->fresh()->volumen_litros);
        $this->assertEquals(40.0, (float) Liquidacion::find($liquidacion->id)->monto_bruto);
    }

    public function test_rechazar_no_toca_la_entrega_y_otro_rol_no_puede_resolver(): void
    {
        $productor = $this->crearProductor();
        $entrega = $this->crearEntrega($productor->proveedor_id);
        Sanctum::actingAs($productor);
        $id = (string) Str::uuid();
        $this->postJson("/api/v1/sync/reclamos/{$id}", $this->cuerpoLitros($entrega->id))->assertOk();

        $this->postJson("/api/v1/reclamos/{$id}/resolver", ['decision' => 'ACEPTAR', 'respuesta' => 'x'])->assertForbidden();

        Sanctum::actingAs(Usuario::factory()->create());
        $this->postJson("/api/v1/reclamos/{$id}/resolver", ['decision' => 'RECHAZAR', 'respuesta' => 'El ticket firmado dice 20 L.'])
            ->assertOk()
            ->assertJsonPath('reclamo.estado', 'RECHAZADO');

        $this->assertEquals(20.0, (float) $entrega->fresh()->volumen_litros);
    }

    public function test_las_bajadas_traen_reclamos_liquidaciones_y_pagos(): void
    {
        $productor = $this->crearProductor();
        PrecioTemporada::factory()->create();
        $entrega = $this->crearEntrega($productor->proveedor_id);
        app(GenerarLiquidacionSemanal::class)->ejecutar(
            $productor->proveedor_id,
            Carbon::now()->startOfWeek(Carbon::THURSDAY)->toDateTimeImmutable(),
        );
        Sanctum::actingAs($productor);
        $id = (string) Str::uuid();
        $this->postJson("/api/v1/sync/reclamos/{$id}", $this->cuerpoLitros($entrega->id))->assertOk();

        $this->getJson('/api/v1/sync/bajada/productor')
            ->assertOk()
            ->assertJsonPath('reclamos.0.id', $id)
            ->assertJsonCount(1, 'liquidaciones')
            ->assertJsonPath('liquidaciones.0.pagos', []);

        Sanctum::actingAs(Usuario::factory()->create());
        $this->getJson('/api/v1/sync/bajada/administrador')
            ->assertOk()
            ->assertJsonPath('reclamos.0.id', $id)
            ->assertJsonPath('reclamos.0.proveedor_nombre', $productor->proveedor->nombre);
    }

    public function test_la_foto_la_ve_el_admin_y_el_dueno_pero_no_otro_productor(): void
    {
        $productor = $this->crearProductor();
        $entrega = $this->crearEntrega($productor->proveedor_id);
        Sanctum::actingAs($productor);
        $id = (string) Str::uuid();
        $this->post("/api/v1/sync/reclamos/{$id}", $this->cuerpoLitros($entrega->id) + [
            'foto' => UploadedFile::fake()->image('ticket.jpg'),
        ], ['Accept' => 'application/json'])->assertOk();

        $this->get("/api/v1/reclamos/{$id}/foto")->assertOk();

        Sanctum::actingAs($this->crearProductor());
        $this->get("/api/v1/reclamos/{$id}/foto")->assertForbidden();

        Sanctum::actingAs(Usuario::factory()->create());
        $this->get("/api/v1/reclamos/{$id}/foto")->assertOk();
    }

    public function test_la_pantalla_web_de_reclamos_es_solo_del_administrador(): void
    {
        $this->actingAs(Usuario::factory()->create())->get('/reclamos')->assertOk()->assertSee('Reclamos');
        $this->actingAs($this->crearProductor())->get('/reclamos')->assertForbidden();
    }

    public function test_desde_la_web_el_admin_acepta_con_respuesta_obligatoria(): void
    {
        $productor = $this->crearProductor();
        $entrega = $this->crearEntrega($productor->proveedor_id);
        Sanctum::actingAs($productor);
        $id = (string) Str::uuid();
        $this->postJson("/api/v1/sync/reclamos/{$id}", $this->cuerpoLitros($entrega->id))->assertOk();

        Livewire::actingAs(Usuario::factory()->create())
            ->test(ReclamosIndex::class)
            ->assertSee($productor->proveedor->nombre)
            ->call('abrir', $id)
            ->call('aceptar')
            ->assertHasErrors('respuesta')
            ->set('respuesta', 'Tienes razón.')
            ->call('aceptar')
            ->assertHasNoErrors();

        $this->assertSame('ACEPTADO', Reclamo::find($id)->estado->value);
        $this->assertEquals(30.0, (float) $entrega->fresh()->volumen_litros);
    }
}
