<?php

declare(strict_types=1);

namespace Tests\Feature\PreciosTemporada;

use App\Domain\Enums\RolUsuario;
use App\Infrastructure\Persistence\Eloquent\PrecioTemporada;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Livewire\PreciosTemporada\Index;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Precios de temporada migrado al modal único (Fase 2 del rediseño, ver conversación): mismo
 * patrón que Acopiadores.
 */
class PantallaPreciosTemporadaTest extends TestCase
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
            ->assertSee('Nuevo precio de temporada')
            ->assertSeeHtml('wire:model="nombreTemporada"')
            ->assertSeeHtml('wire:model="fechaInicio"')
            ->assertSeeHtml('wire:model="fechaFin"')
            ->assertSeeHtml('wire:model="precioPorLitro"');
    }

    public function test_guardar_datos_validos_crea_el_precio_cierra_el_modal_y_el_listado_lo_muestra(): void
    {
        $test = Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->set('nombreTemporada', 'Precio de prueba')
            ->set('fechaInicio', now()->subDays(30)->format('Y-m-d'))
            ->set('fechaFin', now()->addDays(30)->format('Y-m-d'))
            ->set('precioPorLitro', '1.75')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('mostrarFormulario', false);

        $this->assertDatabaseHas('precios_temporada', ['nombre_temporada' => 'Precio de prueba']);
        $test->assertSee('Precio de prueba');
        $test->assertSee('Precio de temporada guardado correctamente.');
    }

    public function test_datos_invalidos_muestra_el_error_y_el_modal_sigue_abierto(): void
    {
        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->set('nombreTemporada', '')
            ->set('fechaInicio', now()->format('Y-m-d'))
            ->set('fechaFin', now()->addDays(30)->format('Y-m-d'))
            ->set('precioPorLitro', '1.75')
            ->call('guardar')
            ->assertHasErrors(['nombreTemporada' => 'required'])
            ->assertSet('mostrarFormulario', true)
            ->assertSee('role="dialog"', false);

        $this->assertDatabaseCount('precios_temporada', 0);
    }

    public function test_editar_abre_el_modal_con_los_datos_cargados(): void
    {
        $precio = PrecioTemporada::factory()->create(['nombre_temporada' => 'Temporada de estiaje']);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('editar', $precio->id)
            ->assertSet('mostrarFormulario', true)
            ->assertSet('precioId', $precio->id)
            ->assertSet('nombreTemporada', 'Temporada de estiaje')
            ->assertSee('Editar precio de temporada');
    }

    public function test_editar_guarda_los_cambios_sin_crear_un_precio_nuevo(): void
    {
        $precio = PrecioTemporada::factory()->create(['precio_por_litro' => 1.70]);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('editar', $precio->id)
            ->set('precioPorLitro', '1.85')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('mostrarFormulario', false);

        $this->assertSame(1.85, $precio->refresh()->precio_por_litro);
        $this->assertSame(1, PrecioTemporada::count());
    }

    public function test_la_ruta_crear_antigua_redirige_al_listado_con_el_modal_abierto(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('precios-temporada.crear'))
            ->assertRedirect(route('precios-temporada.index', ['crear' => 1]));

        $this->get(route('precios-temporada.index', ['crear' => 1]))
            ->assertOk()
            ->assertSee('role="dialog"', false)
            ->assertSee('Nuevo precio de temporada');
    }

    public function test_la_ruta_editar_antigua_redirige_al_listado_con_el_modal_abierto(): void
    {
        $this->actingAs($this->admin());
        $precio = PrecioTemporada::factory()->create();

        $this->get(route('precios-temporada.editar', $precio->id))
            ->assertRedirect(route('precios-temporada.index', ['editar' => $precio->id]));

        $this->get(route('precios-temporada.index', ['editar' => $precio->id]))
            ->assertOk()
            ->assertSee('role="dialog"', false)
            ->assertSee('Editar precio de temporada');
    }

    public function test_solo_administrador_puede_acceder(): void
    {
        $this->actingAs(Usuario::factory()->acopiador()->create());

        $this->get(route('precios-temporada.index'))->assertForbidden();
        $this->get(route('precios-temporada.crear'))->assertForbidden();
    }
}
