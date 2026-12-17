<?php

declare(strict_types=1);

namespace Tests\Feature\Acopiadores;

use App\Domain\Enums\RolUsuario;
use App\Domain\ValueObjects\Sector;
use App\Domain\ValueObjects\Vehiculo;
use App\Infrastructure\Persistence\Eloquent\Acopiador;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Livewire\Acopiadores\Index;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Acopiadores es la primera pantalla migrada al modal único (Fase 2 del rediseño, ver
 * conversación): "Nuevo"/"Editar" ya no navegan a una página aparte, abren
 * <x-modal> sobre el mismo listado (App\Livewire\Acopiadores\Index).
 */
class PantallaAcopiadoresTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Usuario
    {
        return Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]);
    }

    public function test_el_modal_esta_cerrado_por_defecto(): void
    {
        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->assertSet('mostrarFormulario', false)
            ->assertDontSee('role="dialog"', false);
    }

    public function test_nuevo_abre_el_modal_con_los_campos_del_formulario(): void
    {
        CentroAcopio::factory()->create(['nombre' => 'Centro Huata Norte']);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->assertSet('mostrarFormulario', true)
            ->assertSee('role="dialog"', false)
            ->assertSee('Nuevo acopiador')
            ->assertSee('Centro Huata Norte')
            ->assertSeeHtml('wire:model="nombre"')
            ->assertSeeHtml('wire:model="centroAcopioId"')
            ->assertSeeHtml('wire:model="vehiculo"')
            ->assertSeeHtml('wire:model="sectoresAsignados"');
    }

    public function test_guardar_datos_validos_crea_el_acopiador_cierra_el_modal_y_el_listado_lo_muestra(): void
    {
        $centro = CentroAcopio::factory()->create(['nombre' => 'Centro Huata Norte']);

        $test = Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->set('nombre', 'Pedro Chambi Quispe')
            ->set('centroAcopioId', $centro->id)
            ->set('vehiculo', Vehiculo::MOTOCARGA)
            ->set('sectoresAsignados', [Sector::NORTE])
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('mostrarFormulario', false);

        $this->assertDatabaseHas('acopiadores', ['nombre' => 'Pedro Chambi Quispe']);

        // El listado se actualiza en el mismo componente, sin navegar ni recargar.
        $test->assertSee('Pedro Chambi Quispe');
        $test->assertSee('Acopiador guardado correctamente.');
    }

    public function test_datos_invalidos_muestra_el_error_y_el_modal_sigue_abierto(): void
    {
        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->set('nombre', '') // requerido
            ->call('guardar')
            ->assertHasErrors(['nombre' => 'required'])
            ->assertSet('mostrarFormulario', true)
            ->assertSee('role="dialog"', false);

        $this->assertDatabaseCount('acopiadores', 0);
    }

    public function test_editar_abre_el_modal_con_los_datos_cargados(): void
    {
        $centro = CentroAcopio::factory()->create();
        $acopiador = Acopiador::factory()->create([
            'nombre' => 'Julio Mamani Ticona',
            'centro_acopio_id' => $centro->id,
            'vehiculo' => Vehiculo::TURBON,
            'sectores_asignados' => [Sector::SUR],
        ]);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('editar', $acopiador->id)
            ->assertSet('mostrarFormulario', true)
            ->assertSet('acopiadorId', $acopiador->id)
            ->assertSet('nombre', 'Julio Mamani Ticona')
            ->assertSet('centroAcopioId', $centro->id)
            ->assertSet('vehiculo', Vehiculo::TURBON)
            ->assertSet('sectoresAsignados', [Sector::SUR])
            ->assertSee('Editar acopiador');
    }

    public function test_editar_guarda_los_cambios_sin_perder_el_id(): void
    {
        $acopiador = Acopiador::factory()->create(['vehiculo' => Vehiculo::TURBON]);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('editar', $acopiador->id)
            ->set('vehiculo', Vehiculo::MOTOCARGA)
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('mostrarFormulario', false);

        $this->assertSame(Vehiculo::MOTOCARGA, $acopiador->refresh()->vehiculo);
        $this->assertSame(1, Acopiador::count(), 'Editar no debe crear un acopiador nuevo.');
    }

    public function test_la_ruta_crear_antigua_redirige_al_listado_con_el_modal_abierto(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('acopiadores.crear'))
            ->assertRedirect(route('acopiadores.index', ['crear' => 1]));

        $this->get(route('acopiadores.index', ['crear' => 1]))
            ->assertOk()
            ->assertSee('role="dialog"', false)
            ->assertSee('Nuevo acopiador');
    }

    public function test_la_ruta_editar_antigua_redirige_al_listado_con_el_modal_abierto_y_los_datos_cargados(): void
    {
        $this->actingAs($this->admin());
        $acopiador = Acopiador::factory()->create(['nombre' => 'Elsa Condori Apaza']);

        $this->get(route('acopiadores.editar', $acopiador->id))
            ->assertRedirect(route('acopiadores.index', ['editar' => $acopiador->id]));

        $this->get(route('acopiadores.index', ['editar' => $acopiador->id]))
            ->assertOk()
            ->assertSee('role="dialog"', false)
            ->assertSee('Editar acopiador')
            ->assertSee('Elsa Condori Apaza');
    }

    public function test_solo_administrador_puede_acceder(): void
    {
        $this->actingAs(Usuario::factory()->acopiador()->create());

        $this->get(route('acopiadores.index'))->assertForbidden();
        $this->get(route('acopiadores.crear'))->assertForbidden();
    }
}
