<?php

declare(strict_types=1);

namespace Tests\Feature\InsumosLacteos;

use App\Domain\Enums\RolUsuario;
use App\Domain\Enums\UnidadMedida;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Livewire\InsumosLacteos\Index;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Insumos lácteos migrado al modal único (Fase 2 del rediseño, ver conversación): mismo patrón
 * que Acopiadores. Los modales de "Dar de baja" e "Ingreso desde acopio" ya estaban migrados
 * desde la Fase 1, sin cambios acá.
 */
class PantallaInsumosLacteosTest extends TestCase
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
            ->assertSee('Nuevo insumo')
            ->assertSeeHtml('wire:model="nombreInsumo"')
            ->assertSeeHtml('wire:model="unidadMedida"')
            ->assertSeeHtml('wire:model="precioPorUnidad"')
            ->assertSeeHtml('wire:model="stockMinimo"')
            ->assertSeeHtml('wire:model="cantidadInicial"');
    }

    public function test_guardar_datos_validos_crea_el_insumo_cierra_el_modal_y_el_listado_lo_muestra(): void
    {
        $test = Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->set('nombreInsumo', 'Cuajo')
            ->set('unidadMedida', UnidadMedida::LITRO->value)
            ->set('precioPorUnidad', '12.5')
            ->set('stockMinimo', '5')
            ->set('cantidadInicial', '3')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('mostrarFormulario', false);

        $this->assertDatabaseHas('insumos_lacteos', ['nombre_insumo' => 'Cuajo']);
        $test->assertSee('Cuajo');
        $test->assertSee('Insumo guardado correctamente.');
    }

    public function test_datos_invalidos_muestra_el_error_y_el_modal_sigue_abierto(): void
    {
        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->set('nombreInsumo', '')
            ->set('unidadMedida', UnidadMedida::LITRO->value)
            ->set('precioPorUnidad', '12.5')
            ->set('stockMinimo', '5')
            ->set('cantidadInicial', '3')
            ->call('guardar')
            ->assertHasErrors(['nombreInsumo' => 'required'])
            ->assertSet('mostrarFormulario', true)
            ->assertSee('role="dialog"', false);

        $this->assertDatabaseCount('insumos_lacteos', 0);
    }

    public function test_editar_abre_el_modal_con_los_datos_cargados(): void
    {
        $insumo = InsumoLacteo::factory()->create(['nombre_insumo' => 'Leche cruda']);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('editar', $insumo->id)
            ->assertSet('mostrarFormulario', true)
            ->assertSet('insumoId', $insumo->id)
            ->assertSet('nombreInsumo', 'Leche cruda')
            ->assertSee('Editar insumo');
    }

    public function test_editar_guarda_los_cambios_sin_crear_un_insumo_nuevo(): void
    {
        $insumo = InsumoLacteo::factory()->create(['precio_por_unidad' => 3.5]);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('editar', $insumo->id)
            ->set('precioPorUnidad', '5')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('mostrarFormulario', false);

        $this->assertSame(5.0, (float) $insumo->refresh()->precio_por_unidad);
        $this->assertSame(1, InsumoLacteo::count());
    }

    public function test_la_ruta_crear_antigua_redirige_al_listado_con_el_modal_abierto(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('insumos.crear'))
            ->assertRedirect(route('insumos.index', ['crear' => 1]));

        $this->get(route('insumos.index', ['crear' => 1]))
            ->assertOk()
            ->assertSee('role="dialog"', false)
            ->assertSee('Nuevo insumo');
    }

    public function test_la_ruta_editar_antigua_redirige_al_listado_con_el_modal_abierto(): void
    {
        $this->actingAs($this->admin());
        $insumo = InsumoLacteo::factory()->create(['nombre_insumo' => 'Fermento']);

        $this->get(route('insumos.editar', $insumo->id))
            ->assertRedirect(route('insumos.index', ['editar' => $insumo->id]));

        $this->get(route('insumos.index', ['editar' => $insumo->id]))
            ->assertOk()
            ->assertSee('role="dialog"', false)
            ->assertSee('Editar insumo');
    }
}
