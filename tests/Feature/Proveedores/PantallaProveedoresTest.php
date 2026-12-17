<?php

declare(strict_types=1);

namespace Tests\Feature\Proveedores;

use App\Domain\Enums\RolUsuario;
use App\Domain\ValueObjects\Sector;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Livewire\Proveedores\Index;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Proveedores migrado al modal único (Fase 2 del rediseño, ver conversación): mismo patrón que
 * Acopiadores. La Ficha (App\Livewire\Proveedores\Ficha) sigue siendo pantalla aparte, con sus
 * propios modales ya migrados en la Fase 1 — no se tocó.
 */
class PantallaProveedoresTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Usuario
    {
        return Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]);
    }

    public function test_nuevo_abre_el_modal_con_los_campos_del_formulario_y_el_mapa(): void
    {
        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->assertSet('mostrarFormulario', true)
            ->assertSee('role="dialog"', false)
            ->assertSee('Nuevo proveedor')
            ->assertSee('mapaLeaflet', false)
            ->assertSeeHtml('wire:model="nombre"')
            ->assertSeeHtml('wire:model="documento"')
            ->assertSeeHtml('wire:model="telefono"')
            ->assertSeeHtml('wire:model="sector"')
            ->assertSeeHtml('wire:model="numeroVacas"')
            ->assertSeeHtml('wire:model="latitudInicial"')
            ->assertSeeHtml('wire:model="longitudInicial"');
    }

    public function test_guardar_datos_validos_crea_el_proveedor_cierra_el_modal_y_el_listado_lo_muestra(): void
    {
        $test = Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->set('nombre', 'Rosa Quispe Mamani')
            ->set('documento', '87654321')
            ->set('telefono', '71234567')
            ->set('sector', Sector::NORTE)
            ->set('numeroVacas', '4')
            ->set('latitudInicial', -15.75)
            ->set('longitudInicial', -69.95)
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('mostrarFormulario', false);

        $this->assertDatabaseHas('proveedores', ['documento' => '87654321']);
        $test->assertSee('Rosa Quispe Mamani');
        $test->assertSee('Proveedor guardado correctamente.');
    }

    public function test_sin_marcar_ubicacion_muestra_el_error_y_el_modal_sigue_abierto(): void
    {
        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->set('nombre', 'Juana Mamani')
            ->set('documento', '12345678')
            ->set('telefono', '71234567')
            ->set('sector', Sector::NORTE)
            ->set('numeroVacas', '5')
            ->call('guardar')
            ->assertHasErrors(['latitudInicial', 'longitudInicial'])
            ->assertSet('mostrarFormulario', true)
            ->assertSee('role="dialog"', false);

        $this->assertDatabaseCount('proveedores', 0);
    }

    public function test_editar_abre_el_modal_con_los_datos_cargados(): void
    {
        $proveedor = Proveedor::factory()->create(['nombre' => 'Julio Mamani Ticona']);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('editar', $proveedor->id)
            ->assertSet('mostrarFormulario', true)
            ->assertSet('proveedorId', $proveedor->id)
            ->assertSet('nombre', 'Julio Mamani Ticona')
            // La factory ya le da una ubicación activa, así que editar no debe volver a exigirla.
            ->assertSet('necesitaUbicacion', false)
            ->assertSee('Editar proveedor');
    }

    public function test_editar_guarda_los_cambios_sin_crear_un_proveedor_nuevo(): void
    {
        $proveedor = Proveedor::factory()->create(['telefono' => '70000000']);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('editar', $proveedor->id)
            ->set('telefono', '79999999')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('mostrarFormulario', false);

        $this->assertSame('79999999', $proveedor->refresh()->telefono);
        $this->assertSame(1, Proveedor::count());
    }

    public function test_la_ruta_crear_antigua_redirige_al_listado_con_el_modal_abierto(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('proveedores.crear'))
            ->assertRedirect(route('proveedores.index', ['crear' => 1]));

        $this->get(route('proveedores.index', ['crear' => 1]))
            ->assertOk()
            ->assertSee('role="dialog"', false)
            ->assertSee('Nuevo proveedor');
    }

    public function test_la_ruta_editar_antigua_redirige_al_listado_con_el_modal_abierto(): void
    {
        $this->actingAs($this->admin());
        $proveedor = Proveedor::factory()->create(['nombre' => 'Elsa Condori Apaza']);

        $this->get(route('proveedores.editar', $proveedor->id))
            ->assertRedirect(route('proveedores.index', ['editar' => $proveedor->id]));

        $this->get(route('proveedores.index', ['editar' => $proveedor->id]))
            ->assertOk()
            ->assertSee('role="dialog"', false)
            ->assertSee('Editar proveedor');
    }

    public function test_solo_administrador_puede_acceder(): void
    {
        $this->actingAs(Usuario::factory()->acopiador()->create());

        $this->get(route('proveedores.index'))->assertForbidden();
        $this->get(route('proveedores.crear'))->assertForbidden();
    }
}
