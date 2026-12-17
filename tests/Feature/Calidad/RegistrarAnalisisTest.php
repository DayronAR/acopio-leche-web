<?php

declare(strict_types=1);

namespace Tests\Feature\Calidad;

use App\Domain\Enums\RolUsuario;
use App\Infrastructure\Persistence\Eloquent\AnalisisCalidad;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio;
use App\Infrastructure\Persistence\Eloquent\Entrega;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use App\Infrastructure\Persistence\Eloquent\RangoCalidad;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Livewire\Calidad\Index;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Registro de análisis de calidad desde la web (pantalla Calidad, solo ADMINISTRADOR) y subida del
 * análisis registrado en la app (PUT /api/v1/sync/analisis/{id}, docs/api-contrato.md Fase 6).
 */
class RegistrarAnalisisTest extends TestCase
{
    use RefreshDatabase;

    private const LECTURA_NORMAL = [
        'densidad' => 1.031, 'grasa' => 3.5, 'proteina' => 3.2, 'lactosa' => 4.6,
        'temperatura' => 6.0, 'ph' => 6.7, 'porcentaje_agua_anadida' => 0.0,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([['DENSIDAD', 1.028, 1.034], ['GRASA', 3.0, 6.0], ['PROTEINA', 2.9, 3.8], ['LACTOSA', 4.0, 5.0], ['TEMPERATURA', 0.0, 10.0], ['PH', 6.6, 6.8]] as [$parametro, $min, $max]) {
            RangoCalidad::create(['id' => (string) Str::uuid(), 'parametro' => $parametro, 'rango_min' => $min, 'rango_max' => $max]);
        }
    }

    private function admin(): Usuario
    {
        return Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]);
    }

    private function entrega(string $estado = 'Aceptada', array $extra = []): Entrega
    {
        return Entrega::forceCreate($extra + [
            'id' => (string) Str::uuid(),
            'proveedor_id' => Proveedor::factory()->create()->id,
            'centro_acopio_id' => CentroAcopio::factory()->create()->id,
            'fecha' => now()->toDateString(),
            'turno' => 'MANANA',
            'volumen_litros' => 20,
            'cantidad_porongos' => 1,
            'estado_tipo' => $estado,
        ]);
    }

    private function cuerpo(Entrega $entrega, array $lectura = self::LECTURA_NORMAL): array
    {
        return [
            'entrega_id' => $entrega->id,
            'fecha' => '2026-10-20T08:15:00-05:00',
            'lectura' => $lectura,
            'criterio_seleccion' => 'ALEATORIO',
            'origen_dato' => 'INGRESO_MANUAL',
            'firma_productor_presente' => true,
        ];
    }

    // --- Web ---

    public function test_la_pantalla_lista_tambien_los_analisis_normales(): void
    {
        $entrega = $this->entrega();
        Sanctum::actingAs($this->admin());
        $this->putJson('/api/v1/sync/analisis/'.Str::uuid(), $this->cuerpo($entrega))->assertOk();

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->assertSee('Normal')
            ->assertSee($entrega->proveedor->nombre);
    }

    public function test_el_administrador_registra_un_analisis_normal_desde_la_web(): void
    {
        $entrega = $this->entrega('Pendiente');

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->set('entregaId', $entrega->id)
            ->set('densidad', '1.031')->set('grasa', '3.5')->set('proteina', '3.2')->set('lactosa', '4.6')
            ->set('temperatura', '6')->set('ph', '6.7')->set('aguaAnadida', '0')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('mostrarFormulario', false);

        $this->assertSame('NORMAL', AnalisisCalidad::where('entrega_id', $entrega->id)->value('resultado_tipo'));
        $this->assertSame('Aceptada', $entrega->fresh()->estado_tipo);
    }

    public function test_un_analisis_fuera_de_rango_desde_la_web_rechaza_la_entrega(): void
    {
        $entrega = $this->entrega();

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->set('entregaId', $entrega->id)
            ->set('densidad', '1.020')->set('grasa', '3.5')->set('proteina', '3.2')->set('lactosa', '4.6')
            ->set('temperatura', '6')->set('ph', '6.7')->set('aguaAnadida', '0')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertSame('Rechazada', $entrega->fresh()->estado_tipo);
    }

    public function test_con_solo_un_valor_malo_se_registra_y_la_entrega_queda_rechazada(): void
    {
        $entrega = $this->entrega('Pendiente');

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->set('entregaId', $entrega->id)
            ->set('grasa', '1.8')
            ->call('guardar')
            ->assertHasNoErrors();

        $analisis = AnalisisCalidad::where('entrega_id', $entrega->id)->firstOrFail();
        $this->assertSame('FUERA_DE_RANGO', $analisis->resultado_tipo);
        $this->assertSame('MANUAL', $analisis->criterio_seleccion->value ?? $analisis->criterio_seleccion);
        $this->assertSame('Rechazada', $entrega->fresh()->estado_tipo);
    }

    public function test_sin_ningun_valor_pide_al_menos_uno(): void
    {
        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->set('entregaId', $this->entrega('Pendiente')->id)
            ->call('guardar')
            ->assertHasErrors(['densidad']);
    }

    public function test_la_app_sube_un_analisis_con_algunos_valores_y_sin_criterio(): void
    {
        Sanctum::actingAs($this->admin());
        $entrega = $this->entrega();
        $cuerpo = $this->cuerpo($entrega, ['densidad' => 1.031, 'grasa' => 3.6]);
        unset($cuerpo['criterio_seleccion']);

        $this->putJson('/api/v1/sync/analisis/'.Str::uuid(), $cuerpo)
            ->assertOk()
            ->assertJsonPath('resultado_tipo', 'NORMAL');
    }

    public function test_una_entrega_ya_analizada_no_se_puede_volver_a_analizar(): void
    {
        $entrega = $this->entrega();
        $componente = Livewire::actingAs($this->admin())->test(Index::class);
        foreach ([1, 2] as $intento) {
            $componente->call('nuevo')->set('entregaId', $entrega->id)
                ->set('densidad', '1.031')->set('grasa', '3.5')->set('proteina', '3.2')->set('lactosa', '4.6')
                ->set('temperatura', '6')->set('ph', '6.7')->set('aguaAnadida', '0')
                ->call('guardar');
        }

        $componente->assertHasErrors('entregaId');
        $this->assertSame(1, AnalisisCalidad::where('entrega_id', $entrega->id)->count());
    }

    public function test_un_usuario_que_no_es_administrador_no_puede_registrar(): void
    {
        Livewire::actingAs(Usuario::factory()->create(['rol' => RolUsuario::ENCARGADO_PAGOS]))
            ->test(Index::class)
            ->assertDontSee('+ Registrar análisis')
            ->call('nuevo')
            ->assertForbidden();
    }

    // --- API ---

    public function test_la_app_sube_un_analisis_y_el_servidor_lo_clasifica_con_sus_rangos(): void
    {
        $entrega = $this->entrega('Pendiente');
        $id = (string) Str::uuid();
        Sanctum::actingAs($this->admin());

        $this->putJson("/api/v1/sync/analisis/{$id}", $this->cuerpo($entrega, [...self::LECTURA_NORMAL, 'grasa' => 2.0]))
            ->assertOk()
            ->assertJsonPath('id', $id)
            ->assertJsonPath('resultado_tipo', 'FUERA_DE_RANGO')
            ->assertJsonPath('estado_entrega', 'RECHAZADA')
            ->assertJsonPath('aplicado', true);
    }

    public function test_reenviar_el_mismo_analisis_no_lo_duplica(): void
    {
        $entrega = $this->entrega();
        $id = (string) Str::uuid();
        Sanctum::actingAs($this->admin());
        $this->putJson("/api/v1/sync/analisis/{$id}", $this->cuerpo($entrega))->assertOk();

        $this->putJson("/api/v1/sync/analisis/{$id}", $this->cuerpo($entrega))
            ->assertOk()
            ->assertJsonPath('aplicado', false);

        $this->assertSame(1, AnalisisCalidad::where('entrega_id', $entrega->id)->count());
    }

    public function test_un_segundo_analisis_con_otro_id_para_la_misma_entrega_responde_422(): void
    {
        $entrega = $this->entrega();
        Sanctum::actingAs($this->admin());
        $this->putJson('/api/v1/sync/analisis/'.Str::uuid(), $this->cuerpo($entrega))->assertOk();

        $this->putJson('/api/v1/sync/analisis/'.Str::uuid(), $this->cuerpo($entrega))
            ->assertStatus(422)
            ->assertJsonValidationErrors('entrega_id');
    }

    public function test_una_entrega_que_no_esta_en_el_servidor_responde_422(): void
    {
        Sanctum::actingAs($this->admin());

        $this->putJson('/api/v1/sync/analisis/'.Str::uuid(), [...$this->cuerpo($this->entrega()), 'entrega_id' => (string) Str::uuid()])
            ->assertStatus(422)
            ->assertJsonValidationErrors('entrega_id');
    }

    public function test_una_entrega_ya_en_transito_a_planta_guarda_el_analisis_sin_cambiar_su_estado(): void
    {
        $admin = $this->admin();
        $entrega = $this->entrega('EnTransitoAPlanta', ['estado_transportista_id' => $admin->id, 'estado_hora_salida' => now()]);
        Sanctum::actingAs($admin);

        $this->putJson('/api/v1/sync/analisis/'.Str::uuid(), $this->cuerpo($entrega, [...self::LECTURA_NORMAL, 'grasa' => 2.0]))
            ->assertOk()
            ->assertJsonPath('resultado_tipo', 'FUERA_DE_RANGO')
            ->assertJsonPath('estado_entrega', 'EN_TRANSITO');
    }

    public function test_otros_roles_reciben_403_y_sin_token_401(): void
    {
        $this->putJson('/api/v1/sync/analisis/'.Str::uuid(), [])->assertStatus(401);

        Sanctum::actingAs(Usuario::factory()->acopiador()->create());
        $this->putJson('/api/v1/sync/analisis/'.Str::uuid(), [])->assertStatus(403);
    }
}
