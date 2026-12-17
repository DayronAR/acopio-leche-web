<?php

declare(strict_types=1);

namespace Tests\Feature\Compras;

use App\Domain\Enums\OrigenIngresoInsumo;
use App\Domain\Enums\RolUsuario;
use App\Domain\Enums\UnidadMedida;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Livewire\Compras\Index;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Compras migrado al modal único (Fase 2 del rediseño, ver conversación): mismo patrón que
 * Recetas (sin <form>, "Registrar compra" es un wire:click normal). No hay edición de compras —
 * son un hecho histórico con costos congelados —, solo registro (nuevo) y anulación (el modal
 * de anular ya estaba migrado desde la Fase 1, sin cambios acá).
 */
class PantallaComprasTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Usuario
    {
        return Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]);
    }

    private function insumo(): InsumoLacteo
    {
        return InsumoLacteo::factory()->create([
            'origen_ingreso' => OrigenIngresoInsumo::COMPRA,
            'unidad_medida' => UnidadMedida::KILOGRAMO,
        ]);
    }

    public function test_nuevo_abre_el_modal_con_los_campos_del_formulario(): void
    {
        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->assertSet('mostrarFormulario', true)
            ->assertSee('role="dialog"', false)
            ->assertSee('Nueva compra')
            ->assertSeeHtml('wire:model="numeroComprobante"')
            ->assertSee('Hoy, '.now()->format('d/m/Y'))
            ->assertSeeHtml('wire:model="insumoParaAgregar"');
    }

    public function test_agregar_y_quitar_lineas_dentro_del_modal(): void
    {
        $insumo = InsumoLacteo::factory()->create([
            'nombre_insumo' => 'Cuajo en polvo',
            'origen_ingreso' => OrigenIngresoInsumo::COMPRA,
        ]);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->set('insumoParaAgregar', $insumo->id)
            ->set('cantidadParaAgregar', '10')
            ->set('costoUnitarioParaAgregar', '2.5')
            ->call('agregarLinea')
            ->assertHasNoErrors()
            ->assertCount('lineas', 1)
            ->assertSee('Cuajo en polvo')
            ->call('quitarLinea', 0)
            ->assertCount('lineas', 0);
    }

    public function test_guardar_datos_validos_registra_la_compra_cierra_el_modal_y_el_listado_la_muestra(): void
    {
        $insumo = $this->insumo();

        $test = Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->set('numeroComprobante', 'F001-000123')
            ->set('fecha', now()->format('Y-m-d'))
            ->set('insumoParaAgregar', $insumo->id)
            ->set('cantidadParaAgregar', '10')
            ->set('costoUnitarioParaAgregar', '2.5')
            ->call('agregarLinea')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('mostrarFormulario', false);

        $this->assertDatabaseHas('compras', ['numero_comprobante' => 'F001-000123']);
        $test->assertSee('F001-000123');
        $test->assertSee('Compra registrada correctamente');
    }

    public function test_guardar_sin_lineas_muestra_el_error_y_el_modal_sigue_abierto(): void
    {
        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->set('numeroComprobante', 'F001-000999')
            ->set('fecha', now()->format('Y-m-d'))
            ->call('guardar')
            ->assertHasErrors('lineas')
            ->assertSet('mostrarFormulario', true)
            ->assertSee('role="dialog"', false);

        $this->assertDatabaseCount('compras', 0);
    }

    public function test_la_ruta_crear_antigua_redirige_al_listado_con_el_modal_abierto(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('compras.crear'))
            ->assertRedirect(route('compras.index', ['crear' => 1]));

        $this->get(route('compras.index', ['crear' => 1]))
            ->assertOk()
            ->assertSee('role="dialog"', false)
            ->assertSee('Nueva compra');
    }

    public function test_rol_no_autorizado_recibe_403(): void
    {
        $this->actingAs(Usuario::factory()->acopiador()->create());

        $this->get(route('compras.index'))->assertForbidden();
        $this->get(route('compras.crear'))->assertForbidden();
    }
}
