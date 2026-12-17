<?php

declare(strict_types=1);

namespace Tests\Feature\Recetas;

use App\Domain\Enums\CategoriaProductoDerivado;
use App\Domain\Enums\RolUsuario;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\Receta;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Livewire\Recetas\Index;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Recetas migrado al modal único (Fase 2 del rediseño, ver conversación): mismo patrón que
 * Acopiadores. La Ficha (App\Livewire\Recetas\Ficha) sigue siendo pantalla aparte — no se tocó.
 * Sin <form>: "Guardar receta" es un wire:click normal (como ya era), no hizo falta el
 * id/form= que sí necesitan las pantallas con <form wire:submit>.
 */
class PantallaRecetasTest extends TestCase
{
    use RefreshDatabase;

    private function productor(): Usuario
    {
        return Usuario::factory()->create(['rol' => RolUsuario::PRODUCTOR_LACTEOS]);
    }

    public function test_nuevo_abre_el_modal_con_los_campos_del_formulario(): void
    {
        Livewire::actingAs($this->productor())
            ->test(Index::class)
            ->call('nuevo')
            ->assertSet('mostrarFormulario', true)
            ->assertSee('role="dialog"', false)
            ->assertSee('Nueva receta')
            ->assertSeeHtml('wire:model="nombreProducto"')
            ->assertSeeHtml('wire:model="categoria"')
            ->assertSeeHtml('wire:model="tiempoPreparacionMinutos"')
            ->assertSeeHtml('wire:model="tiempoProcesoMinutos"')
            ->assertSeeHtml('wire:model="temperaturaConservacion"');
    }

    public function test_agregar_y_quitar_ingredientes_dentro_del_modal(): void
    {
        $insumo = InsumoLacteo::factory()->create(['nombre_insumo' => 'Leche cruda']);

        Livewire::actingAs($this->productor())
            ->test(Index::class)
            ->call('nuevo')
            ->set('insumoParaAgregar', $insumo->id)
            ->set('cantidadParaAgregar', '2.5')
            ->call('agregarIngrediente')
            ->assertHasNoErrors()
            ->assertCount('ingredientes', 1)
            ->assertSee('Leche cruda')
            ->call('quitarIngrediente', 0)
            ->assertCount('ingredientes', 0);
    }

    public function test_guardar_datos_validos_crea_la_receta_cierra_el_modal_y_el_listado_la_muestra(): void
    {
        $insumo = InsumoLacteo::factory()->create();

        $test = Livewire::actingAs($this->productor())
            ->test(Index::class)
            ->call('nuevo')
            ->set('nombreProducto', 'Queso fresco')
            ->set('categoria', CategoriaProductoDerivado::QUESO->value)
            ->set('tiempoPreparacionMinutos', '60')
            ->set('tiempoProcesoMinutos', '240')
            ->set('temperaturaConservacion', '2-6 °C')
            ->set('insumoParaAgregar', $insumo->id)
            ->set('cantidadParaAgregar', '2.5')
            ->call('agregarIngrediente')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('mostrarFormulario', false);

        $this->assertDatabaseHas('recetas', ['nombre_producto' => 'Queso fresco']);
        $test->assertSee('Queso fresco');
        $test->assertSee('Receta guardada correctamente.');
    }

    public function test_guardar_sin_ingredientes_muestra_el_error_y_el_modal_sigue_abierto(): void
    {
        Livewire::actingAs($this->productor())
            ->test(Index::class)
            ->call('nuevo')
            ->set('nombreProducto', 'Queso sin ingredientes')
            ->set('categoria', CategoriaProductoDerivado::QUESO->value)
            ->set('tiempoPreparacionMinutos', '60')
            ->set('tiempoProcesoMinutos', '240')
            ->set('temperaturaConservacion', '2-6 °C')
            ->call('guardar')
            ->assertHasErrors('ingredientes')
            ->assertSet('mostrarFormulario', true)
            ->assertSee('role="dialog"', false);

        $this->assertDatabaseCount('recetas', 0);
    }

    public function test_editar_abre_el_modal_con_los_datos_y_los_ingredientes_cargados(): void
    {
        $insumo = InsumoLacteo::factory()->create(['nombre_insumo' => 'Cuajo en polvo']);

        $test = Livewire::actingAs($this->productor())
            ->test(Index::class)
            ->call('nuevo')
            ->set('nombreProducto', 'Queso andino')
            ->set('categoria', CategoriaProductoDerivado::QUESO->value)
            ->set('tiempoPreparacionMinutos', '45')
            ->set('tiempoProcesoMinutos', '180')
            ->set('temperaturaConservacion', '2-6 °C')
            ->set('insumoParaAgregar', $insumo->id)
            ->set('cantidadParaAgregar', '1')
            ->call('agregarIngrediente')
            ->call('guardar');

        $receta = Receta::where('nombre_producto', 'Queso andino')->firstOrFail();

        $test->call('editar', $receta->id)
            ->assertSet('mostrarFormulario', true)
            ->assertSet('recetaId', $receta->id)
            ->assertSet('nombreProducto', 'Queso andino')
            ->assertCount('ingredientes', 1)
            ->assertSee('Cuajo en polvo')
            ->assertSee('Editar receta');
    }

    public function test_editar_guarda_los_cambios_sin_crear_una_receta_nueva(): void
    {
        $insumo = InsumoLacteo::factory()->create();

        $test = Livewire::actingAs($this->productor())
            ->test(Index::class)
            ->call('nuevo')
            ->set('nombreProducto', 'Queso original')
            ->set('categoria', CategoriaProductoDerivado::QUESO->value)
            ->set('tiempoPreparacionMinutos', '60')
            ->set('tiempoProcesoMinutos', '240')
            ->set('temperaturaConservacion', '2-6 °C')
            ->set('insumoParaAgregar', $insumo->id)
            ->set('cantidadParaAgregar', '1')
            ->call('agregarIngrediente')
            ->call('guardar');

        $receta = Receta::where('nombre_producto', 'Queso original')->firstOrFail();

        $test->call('editar', $receta->id)
            ->set('temperaturaConservacion', '0-4 °C')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('mostrarFormulario', false);

        $this->assertSame('0-4 °C', $receta->refresh()->temperatura_conservacion);
        $this->assertSame(1, Receta::count());
    }

    public function test_la_ruta_crear_antigua_redirige_al_listado_con_el_modal_abierto(): void
    {
        $this->actingAs($this->productor());

        $this->get(route('recetas.crear'))
            ->assertRedirect(route('recetas.index', ['crear' => 1]));

        $this->get(route('recetas.index', ['crear' => 1]))
            ->assertOk()
            ->assertSee('role="dialog"', false)
            ->assertSee('Nueva receta');
    }

    public function test_la_ruta_editar_antigua_redirige_al_listado_con_el_modal_abierto(): void
    {
        $this->actingAs($this->productor());
        $insumo = InsumoLacteo::factory()->create();

        $test = Livewire::test(Index::class)
            ->call('nuevo')
            ->set('nombreProducto', 'Queso de prueba')
            ->set('categoria', CategoriaProductoDerivado::QUESO->value)
            ->set('tiempoPreparacionMinutos', '60')
            ->set('tiempoProcesoMinutos', '240')
            ->set('temperaturaConservacion', '2-6 °C')
            ->set('insumoParaAgregar', $insumo->id)
            ->set('cantidadParaAgregar', '1')
            ->call('agregarIngrediente')
            ->call('guardar');

        $receta = Receta::where('nombre_producto', 'Queso de prueba')->firstOrFail();

        $this->get(route('recetas.editar', $receta->id))
            ->assertRedirect(route('recetas.index', ['editar' => $receta->id]));

        $this->get(route('recetas.index', ['editar' => $receta->id]))
            ->assertOk()
            ->assertSee('role="dialog"', false)
            ->assertSee('Editar receta');
    }
}
