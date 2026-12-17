<?php

declare(strict_types=1);

namespace Tests\Feature\Reuniones;

use App\Application\Reuniones\GuardarReunion;
use App\Domain\Enums\RolUsuario;
use App\Domain\Enums\TipoEvento;
use App\Infrastructure\Persistence\Eloquent\Reunion;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Livewire\Reuniones\Index;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Reuniones migrado al modal único (Fase 2 del rediseño, ver conversación): mismo patrón que
 * Acopiadores. Reunion no tiene factory (no existía antes de esta migración); se siembra con
 * GuardarReunion, igual que el resto de la app cuando no hay factory.
 */
class PantallaReunionesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Usuario
    {
        return Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]);
    }

    private function crearReunion(array $sobrescribir = []): Reunion
    {
        $datos = array_merge([
            'tema' => 'Reunión de prueba',
            'lugar' => 'Centro Huata',
        ], $sobrescribir);

        $modelo = app(GuardarReunion::class)->ejecutar(
            id: null,
            tipo: TipoEvento::REUNION,
            tema: $datos['tema'],
            fecha: new \DateTimeImmutable('2026-09-22'),
            horaInicioMinutos: 9 * 60,
            horaFinMinutos: 10 * 60,
            lugar: $datos['lugar'],
        );

        return Reunion::findOrFail($modelo->id);
    }

    public function test_nuevo_abre_el_modal_con_los_campos_del_formulario(): void
    {
        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->assertSet('mostrarFormulario', true)
            ->assertSee('role="dialog"', false)
            ->assertSee('Nueva reunión')
            ->assertSeeHtml('wire:model="tema"')
            ->assertSeeHtml('wire:model="fecha"')
            ->assertSeeHtml('wire:model="horaInicio"')
            ->assertSeeHtml('wire:model="horaFin"')
            ->assertSeeHtml('wire:model="lugar"');
    }

    public function test_guardar_datos_validos_crea_la_reunion_cierra_el_modal_y_el_listado_la_muestra(): void
    {
        $test = Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->set('tipo', TipoEvento::REUNION->value)
            ->set('tema', 'Coordinación de rutas')
            ->set('fecha', now()->format('Y-m-d'))
            ->set('horaInicio', '09:00')
            ->set('horaFin', '10:00')
            ->set('lugar', 'Centro Huata')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('mostrarFormulario', false);

        $this->assertDatabaseHas('reuniones', ['tema' => 'Coordinación de rutas']);
        $test->assertSee('Coordinación de rutas');
        $test->assertSee('Reunión guardada correctamente.');
    }

    public function test_datos_invalidos_muestra_el_error_y_el_modal_sigue_abierto(): void
    {
        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->set('tema', '')
            ->set('fecha', now()->format('Y-m-d'))
            ->set('horaInicio', '09:00')
            ->set('horaFin', '10:00')
            ->set('lugar', 'Centro Huata')
            ->call('guardar')
            ->assertHasErrors(['tema' => 'required'])
            ->assertSet('mostrarFormulario', true)
            ->assertSee('role="dialog"', false);

        $this->assertDatabaseCount('reuniones', 0);
    }

    public function test_editar_abre_el_modal_con_los_datos_cargados(): void
    {
        $reunion = $this->crearReunion([
            'tema' => 'Capacitación en calidad',
            'lugar' => 'Centro Coyme',
        ]);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('editar', $reunion->id)
            ->assertSet('mostrarFormulario', true)
            ->assertSet('reunionId', $reunion->id)
            ->assertSet('tema', 'Capacitación en calidad')
            ->assertSet('lugar', 'Centro Coyme')
            ->assertSee('Editar reunión');
    }

    public function test_editar_guarda_los_cambios_sin_crear_una_reunion_nueva(): void
    {
        $reunion = $this->crearReunion(['lugar' => 'Centro Huata']);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('editar', $reunion->id)
            ->set('lugar', 'Centro Coyme')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('mostrarFormulario', false);

        $this->assertSame('Centro Coyme', $reunion->refresh()->lugar);
        $this->assertSame(1, Reunion::count());
    }

    public function test_la_ruta_crear_antigua_redirige_al_listado_con_el_modal_abierto(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('reuniones.crear'))
            ->assertRedirect(route('reuniones.index', ['crear' => 1]));

        $this->get(route('reuniones.index', ['crear' => 1]))
            ->assertOk()
            ->assertSee('role="dialog"', false)
            ->assertSee('Nueva reunión');
    }

    public function test_la_ruta_editar_antigua_redirige_al_listado_con_el_modal_abierto(): void
    {
        $this->actingAs($this->admin());
        $reunion = $this->crearReunion();

        $this->get(route('reuniones.editar', $reunion->id))
            ->assertRedirect(route('reuniones.index', ['editar' => $reunion->id]));

        $this->get(route('reuniones.index', ['editar' => $reunion->id]))
            ->assertOk()
            ->assertSee('role="dialog"', false)
            ->assertSee('Editar reunión');
    }

    public function test_solo_administrador_puede_acceder(): void
    {
        $this->actingAs(Usuario::factory()->acopiador()->create());

        $this->get(route('reuniones.index'))->assertForbidden();
        $this->get(route('reuniones.crear'))->assertForbidden();
    }
}
