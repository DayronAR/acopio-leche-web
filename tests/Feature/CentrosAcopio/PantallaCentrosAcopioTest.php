<?php

declare(strict_types=1);

namespace Tests\Feature\CentrosAcopio;

use App\Domain\Enums\RolUsuario;
use App\Domain\Enums\TipoCentroAcopio;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Livewire\CentrosAcopio\Index;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Centros de acopio migrado al modal único (Fase 2 del rediseño, ver conversación): mismo
 * patrón que Acopiadores.
 */
class PantallaCentrosAcopioTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Usuario
    {
        return Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]);
    }

    public function test_nuevo_abre_el_modal_con_los_campos_del_formulario(): void
    {
        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->assertSet('mostrarFormulario', true)
            ->assertSee('role="dialog"', false)
            ->assertSee('Nuevo centro de acopio')
            ->assertSeeHtml('wire:model="nombre"')
            ->assertSeeHtml('wire:model="ubicacion"')
            ->assertSeeHtml('wire:model="capacidadLitrosDia"')
            ->assertSeeHtml('wire:model="capacidadTanqueLitros"')
            ->assertSeeHtml('wire:model="tipoCentro"');
    }

    public function test_guardar_datos_validos_crea_el_centro_cierra_el_modal_y_el_listado_lo_muestra(): void
    {
        $test = Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->set('nombre', 'Centro Nuevo')
            ->set('ubicacion', 'Distrito de Huata')
            ->set('capacidadLitrosDia', '1000')
            ->set('capacidadTanqueLitros', '1500')
            ->set('tipoCentro', TipoCentroAcopio::CENTRO_SECTOR->value)
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('mostrarFormulario', false);

        $this->assertDatabaseHas('centros_acopio', ['nombre' => 'Centro Nuevo']);
        $test->assertSee('Centro Nuevo');
        $test->assertSee('Centro de acopio guardado correctamente.');
    }

    public function test_datos_invalidos_muestra_el_error_y_el_modal_sigue_abierto(): void
    {
        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->set('nombre', '')
            ->call('guardar')
            ->assertHasErrors(['nombre' => 'required'])
            ->assertSet('mostrarFormulario', true)
            ->assertSee('role="dialog"', false);

        $this->assertDatabaseCount('centros_acopio', 0);
    }

    public function test_editar_abre_el_modal_con_los_datos_cargados(): void
    {
        $centro = CentroAcopio::factory()->create([
            'nombre' => 'Centro Huata Norte',
            'ubicacion' => 'Distrito de Huata',
            'capacidad_litros_dia' => 800,
        ]);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('editar', $centro->id)
            ->assertSet('mostrarFormulario', true)
            ->assertSet('centroId', $centro->id)
            ->assertSet('nombre', 'Centro Huata Norte')
            ->assertSet('ubicacion', 'Distrito de Huata')
            ->assertSee('Editar centro de acopio');
    }

    public function test_editar_guarda_los_cambios_sin_crear_un_centro_nuevo(): void
    {
        $centro = CentroAcopio::factory()->create(['ubicacion' => 'Antigua']);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('editar', $centro->id)
            ->set('ubicacion', 'Nueva')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('mostrarFormulario', false);

        $this->assertSame('Nueva', $centro->refresh()->ubicacion);
        $this->assertSame(1, CentroAcopio::count());
    }

    public function test_la_ruta_crear_antigua_redirige_al_listado_con_el_modal_abierto(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('centros-acopio.crear'))
            ->assertRedirect(route('centros-acopio.index', ['crear' => 1]));

        $this->get(route('centros-acopio.index', ['crear' => 1]))
            ->assertOk()
            ->assertSee('role="dialog"', false)
            ->assertSee('Nuevo centro de acopio');
    }

    public function test_la_ruta_editar_antigua_redirige_al_listado_con_el_modal_abierto(): void
    {
        $this->actingAs($this->admin());
        $centro = CentroAcopio::factory()->create(['nombre' => 'Centro Sur']);

        $this->get(route('centros-acopio.editar', $centro->id))
            ->assertRedirect(route('centros-acopio.index', ['editar' => $centro->id]));

        $this->get(route('centros-acopio.index', ['editar' => $centro->id]))
            ->assertOk()
            ->assertSee('role="dialog"', false)
            ->assertSee('Editar centro de acopio');
    }

    public function test_solo_administrador_puede_acceder(): void
    {
        $this->actingAs(Usuario::factory()->acopiador()->create());

        $this->get(route('centros-acopio.index'))->assertForbidden();
        $this->get(route('centros-acopio.crear'))->assertForbidden();
    }
}
