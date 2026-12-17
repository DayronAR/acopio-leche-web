<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Application\Liquidaciones\GenerarLiquidacionSemanal;
use App\Domain\Enums\RolUsuario;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio;
use App\Infrastructure\Persistence\Eloquent\Entrega;
use App\Infrastructure\Persistence\Eloquent\PagoEntrega;
use App\Infrastructure\Persistence\Eloquent\PrecioTemporada;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Livewire\Ventas\Formulario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Fase 10 (pagos desde la app del encargado) y la consulta de DNI/RUC para ventas (Fase 8), con
 * el servicio externo simulado con Http::fake.
 */
class PagosYConsultaDocumentoApiTest extends TestCase
{
    use RefreshDatabase;

    private function crearEncargado(): Usuario
    {
        return Usuario::factory()->create(['rol' => RolUsuario::ENCARGADO_PAGOS]);
    }

    private function crearLiquidacion(): string
    {
        PrecioTemporada::factory()->create(['precio_por_litro' => 2.00]);
        $proveedor = Proveedor::factory()->create();
        $entrega = new Entrega;
        $entrega->forceFill([
            'id' => (string) Str::uuid(),
            'proveedor_id' => $proveedor->id,
            'centro_acopio_id' => CentroAcopio::factory()->create()->id,
            'fecha' => now()->format('Y-m-d'),
            'turno' => 'MANANA',
            'volumen_litros' => 20,
            'cantidad_porongos' => 1,
            'estado_tipo' => 'Aceptada',
        ])->save();

        return app(GenerarLiquidacionSemanal::class)->ejecutar(
            $proveedor->id,
            Carbon::now()->startOfWeek(Carbon::THURSDAY)->toDateTimeImmutable(),
        )->id;
    }

    /** @return array<string, mixed> */
    private function cuerpoPago(string $liquidacionId): array
    {
        return [
            'liquidacion_id' => $liquidacionId,
            'monto' => '40.00',
            'fecha_hora' => now()->format('Y-m-d\TH:i:sP'),
            'metodo_pago' => 'EFECTIVO',
            'notas' => 'Pagado en el centro',
        ];
    }

    public function test_el_encargado_sube_un_pago_y_reenviarlo_no_lo_duplica(): void
    {
        $encargado = $this->crearEncargado();
        Sanctum::actingAs($encargado);
        $liquidacionId = $this->crearLiquidacion();
        $id = (string) Str::uuid();

        $this->putJson("/api/v1/sync/pagos/{$id}", $this->cuerpoPago($liquidacionId))->assertOk()->assertJsonPath('aplicado', true);
        $this->putJson("/api/v1/sync/pagos/{$id}", $this->cuerpoPago($liquidacionId))->assertOk()->assertJsonPath('aplicado', false);

        $this->assertSame(1, PagoEntrega::count());
        $this->assertSame($encargado->id, PagoEntrega::find($id)->encargado_id);
    }

    public function test_pago_de_una_liquidacion_inexistente_responde_422(): void
    {
        Sanctum::actingAs($this->crearEncargado());

        $this->putJson('/api/v1/sync/pagos/'.Str::uuid(), $this->cuerpoPago((string) Str::uuid()))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('liquidacion_id');
    }

    public function test_solo_el_encargado_usa_los_endpoints_de_pagos(): void
    {
        Sanctum::actingAs(Usuario::factory()->create());

        $this->getJson('/api/v1/sync/bajada/pagos')->assertForbidden();
        $this->putJson('/api/v1/sync/pagos/'.Str::uuid(), [])->assertForbidden();
    }

    public function test_la_bajada_de_pagos_trae_liquidaciones_con_sus_pagos_y_el_padron(): void
    {
        $encargado = $this->crearEncargado();
        Sanctum::actingAs($encargado);
        $liquidacionId = $this->crearLiquidacion();
        $this->putJson('/api/v1/sync/pagos/'.Str::uuid(), $this->cuerpoPago($liquidacionId))->assertOk();
        // La bajada incremental incluye lo cambiado en el mismo segundo (>=): se deja pasar tiempo.
        $this->travel(5)->minutes();

        $respuesta = $this->getJson('/api/v1/sync/bajada/pagos')
            ->assertOk()
            ->assertJsonPath('liquidaciones.0.id', $liquidacionId)
            ->assertJsonPath('liquidaciones.0.pagos.0.encargado_id', $encargado->id)
            ->assertJsonPath('liquidaciones.0.pagos.0.monto', '40.00')
            ->assertJsonCount(1, 'proveedores');

        $this->getJson('/api/v1/sync/bajada/pagos?desde='.urlencode($respuesta->json('servidor_hasta')))
            ->assertOk()
            ->assertJsonCount(0, 'liquidaciones');
    }

    public function test_consulta_un_ruc_y_avisa_si_no_esta_activo(): void
    {
        config(['services.decolecta.token' => 'token-de-prueba']);
        Http::fake([
            'api.decolecta.com/v1/sunat/ruc*' => Http::response([
                'razon_social' => 'BODEGA CENTRAL S.A.C.',
                'numero_documento' => '20123456789',
                'estado' => 'BAJA DE OFICIO',
                'condicion' => 'HABIDO',
                'direccion' => 'JR. LIMA 123',
                'distrito' => 'JULIACA',
                'provincia' => 'SAN ROMAN',
                'departamento' => 'PUNO',
                'es_agente_retencion' => true,
            ]),
        ]);
        Sanctum::actingAs(Usuario::factory()->create());

        $this->getJson('/api/v1/clientes/consulta?tipo=RUC&numero=20123456789')
            ->assertOk()
            ->assertJsonPath('encontrado', true)
            ->assertJsonPath('nombre', 'BODEGA CENTRAL S.A.C.')
            ->assertJsonPath('direccion', 'JR. LIMA 123, JULIACA, SAN ROMAN, PUNO')
            ->assertJsonPath('agente_retencion', true)
            ->assertJsonPath('advertencia', 'El RUC figura como BAJA DE OFICIO en SUNAT. Es agente de retención del IGV: al pagar una factura puede retener una parte del IGV.');

        Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'Bearer token-de-prueba'));
    }

    public function test_no_repite_provincia_ni_departamento_iguales_ni_guiones(): void
    {
        config(['services.decolecta.token' => 'token-de-prueba']);
        Http::fake([
            'api.decolecta.com/v1/sunat/ruc*' => Http::response([
                'razon_social' => 'LACTEOS PUNO S.A.C.', 'estado' => 'ACTIVO', 'condicion' => 'HABIDO',
                'direccion' => 'AV. EL SOL 45', 'distrito' => 'PUNO', 'provincia' => 'PUNO', 'departamento' => '-',
                'es_agente_retencion' => false,
            ]),
        ]);
        Sanctum::actingAs(Usuario::factory()->create());

        $this->getJson('/api/v1/clientes/consulta?tipo=RUC&numero=20555555555')
            ->assertJsonPath('direccion', 'AV. EL SOL 45, PUNO')
            ->assertJsonPath('advertencia', null);
    }

    public function test_consulta_un_dni_y_guarda_la_respuesta_para_no_repetir_la_consulta(): void
    {
        config(['services.decolecta.token' => 'token-de-prueba']);
        Http::fake([
            'api.decolecta.com/v1/reniec/dni*' => Http::response([
                'first_name' => 'ROSA', 'first_last_name' => 'QUISPE', 'second_last_name' => 'MAMANI',
                'full_name' => 'QUISPE MAMANI ROSA', 'document_number' => '12345678',
            ]),
        ]);
        Sanctum::actingAs(Usuario::factory()->create());

        $this->getJson('/api/v1/clientes/consulta?tipo=DNI&numero=12345678')->assertJsonPath('nombre', 'ROSA QUISPE MAMANI');
        $this->getJson('/api/v1/clientes/consulta?tipo=DNI&numero=12345678')->assertJsonPath('nombre', 'ROSA QUISPE MAMANI');

        Http::assertSentCount(1);
    }

    public function test_sin_token_la_consulta_responde_no_disponible(): void
    {
        config(['services.decolecta.token' => null]);
        Http::fake();
        Sanctum::actingAs(Usuario::factory()->create());

        $this->getJson('/api/v1/clientes/consulta?tipo=DNI&numero=12345678')
            ->assertOk()
            ->assertJsonPath('disponible', false)
            ->assertJsonPath('encontrado', false);

        Http::assertNothingSent();
    }

    public function test_el_formulario_web_de_ventas_autocompleta_el_cliente_sin_pisar_lo_escrito(): void
    {
        config(['services.decolecta.token' => 'token-de-prueba']);
        Http::fake([
            'api.decolecta.com/v1/reniec/dni*' => Http::response(['first_name' => 'ROSA', 'first_last_name' => 'QUISPE', 'second_last_name' => 'MAMANI']),
        ]);

        Livewire::actingAs(Usuario::factory()->create())
            ->test(Formulario::class)
            ->set('tipoDocumentoCliente', 'DNI')
            ->set('numeroDocumentoCliente', '12345678')
            ->assertSet('nombreCliente', 'ROSA QUISPE MAMANI')
            ->set('nombreCliente', 'Rosa Quispe (mi vecina)')
            ->set('numeroDocumentoCliente', '1234567')
            ->set('numeroDocumentoCliente', '12345678')
            ->assertSet('nombreCliente', 'Rosa Quispe (mi vecina)');
    }

    public function test_un_limite_de_consultas_no_se_toma_como_documento_inexistente_ni_se_guarda(): void
    {
        config(['services.decolecta.token' => 'token-de-prueba']);
        Http::fakeSequence('api.decolecta.com/v1/reniec/dni*')
            ->push(['message' => 'Too Many Requests'], 429)
            ->push(['first_name' => 'ROSA', 'first_last_name' => 'QUISPE', 'second_last_name' => 'MAMANI']);
        Sanctum::actingAs(Usuario::factory()->create());

        $this->getJson('/api/v1/clientes/consulta?tipo=DNI&numero=12345678')
            ->assertJsonPath('disponible', false)
            ->assertJsonPath('mensaje', 'Se acabaron las consultas de DNI/RUC del plan por ahora: escribe los datos a mano.');

        // Al volver el servicio, el mismo DNI sí se encuentra (no quedó guardado como inexistente).
        $this->getJson('/api/v1/clientes/consulta?tipo=DNI&numero=12345678')->assertJsonPath('nombre', 'ROSA QUISPE MAMANI');
    }

    public function test_un_token_rechazado_avisa_que_hay_que_revisarlo(): void
    {
        config(['services.decolecta.token' => 'token-vencido']);
        Http::fake(['api.decolecta.com/v1/sunat/ruc*' => Http::response(['message' => 'Unauthorized'], 401)]);
        Sanctum::actingAs(Usuario::factory()->create());

        $this->getJson('/api/v1/clientes/consulta?tipo=RUC&numero=20123456789')
            ->assertJsonPath('disponible', false)
            ->assertJsonPath('mensaje', 'El token de consulta de DNI/RUC no es válido o venció: revisa DECOLECTA_TOKEN en el servidor.');
    }

    public function test_la_segunda_consulta_sale_de_una_cache_que_serializa_como_en_el_servidor(): void
    {
        // En Hostinger la caché es de base de datos (serializa); con la de arreglo de las pruebas
        // no se veía que el objeto guardado volvía como __PHP_Incomplete_Class.
        config(['cache.default' => 'file', 'services.decolecta.token' => 'token-de-prueba']);
        Cache::flush();
        Http::fake([
            'api.decolecta.com/v1/sunat/ruc*' => Http::response([
                'razon_social' => 'LACTEOS PUNO S.A.C.', 'estado' => 'ACTIVO', 'condicion' => 'HABIDO',
                'direccion' => 'AV. EL SOL 45', 'es_agente_retencion' => false,
            ]),
        ]);
        Sanctum::actingAs(Usuario::factory()->create());

        $this->getJson('/api/v1/clientes/consulta?tipo=RUC&numero=20555555555')->assertJsonPath('nombre', 'LACTEOS PUNO S.A.C.');
        $this->getJson('/api/v1/clientes/consulta?tipo=RUC&numero=20555555555')
            ->assertOk()
            ->assertJsonPath('nombre', 'LACTEOS PUNO S.A.C.')
            ->assertJsonPath('direccion', 'AV. EL SOL 45');

        Http::assertSentCount(1);
        Cache::flush();
    }
}
