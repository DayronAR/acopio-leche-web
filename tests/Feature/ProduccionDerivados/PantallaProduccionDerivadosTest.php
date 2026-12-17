<?php

declare(strict_types=1);

namespace Tests\Feature\ProduccionDerivados;

use App\Application\Recetas\GuardarReceta;
use App\Domain\Enums\CategoriaProductoDerivado;
use App\Domain\Enums\RolUsuario;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\ProduccionDerivado;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Livewire\ProduccionDerivados\Index;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Producción de derivados migrado al modal único (Fase 2 del rediseño, ver conversación): mismo
 * patrón que Compras (sin "editar" — una producción es un hecho histórico con costo congelado).
 * "Anular" no es un modal, sigue siendo un wire:confirm directo sobre la fila (ahora sobre la
 * línea/receta, no sobre la producción entera), sin cambios acá.
 */
class PantallaProduccionDerivadosTest extends TestCase
{
    use RefreshDatabase;

    private function productor(): Usuario
    {
        return Usuario::factory()->create(['rol' => RolUsuario::PRODUCTOR_LACTEOS]);
    }

    private function receta(): object
    {
        $insumo = InsumoLacteo::factory()->create(['nombre_insumo' => 'Leche cruda', 'cantidad_disponible' => 100.0]);

        return app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: 'Queso fresco',
            categoria: CategoriaProductoDerivado::QUESO,
            tiempoPreparacionMinutos: 30,
            tiempoProcesoMinutos: 60,
            temperaturaConservacion: '2-6 °C',
            ingredientes: [['insumoId' => $insumo->id, 'cantidad' => 5.0]],
        );
    }

    public function test_nuevo_abre_el_modal_con_los_campos_del_formulario(): void
    {
        Livewire::actingAs($this->productor())
            ->test(Index::class)
            ->call('nuevo')
            ->assertSet('mostrarFormulario', true)
            ->assertSee('role="dialog"', false)
            ->assertSee('Nueva producción')
            ->assertSeeHtml('wire:model.live="lineas.0.recetaId"')
            ->assertSeeHtml('wire:model.live="lineas.0.cantidadUnidades"')
            // Lote y fecha los pone el sistema: se muestran, no se escriben.
            ->assertSee('L-'.now()->format('ymd').'-01')
            ->assertSee('Hoy, '.now()->format('d/m/Y'));
    }

    public function test_elegir_receta_y_cantidad_calcula_la_vista_previa_de_consumo(): void
    {
        $receta = $this->receta();

        Livewire::actingAs($this->productor())
            ->test(Index::class)
            ->call('nuevo')
            ->set('lineas.0.recetaId', $receta->id)
            ->set('lineas.0.cantidadUnidades', '2')
            ->assertSet('requerimientos.0.alcanza', true)
            ->assertSee('Leche cruda');
    }

    public function test_guardar_datos_validos_registra_la_produccion_cierra_el_modal_y_el_listado_la_muestra(): void
    {
        $receta = $this->receta();

        $test = Livewire::actingAs($this->productor())
            ->test(Index::class)
            ->call('nuevo')
            ->set('lineas.0.recetaId', $receta->id)
            ->set('lineas.0.cantidadUnidades', '2')
            ->set('codigoLote', 'LOTE-001')
            ->set('fechaProduccion', now()->format('Y-m-d'))
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('mostrarFormulario', false);

        $this->assertDatabaseHas('producciones_derivado', ['codigo_lote' => 'LOTE-001']);
        $test->assertSee('LOTE-001');
        $test->assertSee('Producción registrada correctamente');
    }

    public function test_guardar_sin_stock_suficiente_muestra_los_faltantes_y_el_modal_sigue_abierto(): void
    {
        $insumo = InsumoLacteo::factory()->create(['nombre_insumo' => 'Leche cruda', 'cantidad_disponible' => 1.0]);
        $receta = app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: 'Queso escaso',
            categoria: CategoriaProductoDerivado::QUESO,
            tiempoPreparacionMinutos: 30,
            tiempoProcesoMinutos: 60,
            temperaturaConservacion: '2-6 °C',
            ingredientes: [['insumoId' => $insumo->id, 'cantidad' => 5.0]],
        );

        Livewire::actingAs($this->productor())
            ->test(Index::class)
            ->call('nuevo')
            ->set('lineas.0.recetaId', $receta->id)
            ->set('lineas.0.cantidadUnidades', '10')
            ->set('codigoLote', 'LOTE-002')
            ->set('fechaProduccion', now()->format('Y-m-d'))
            ->call('guardar')
            ->assertSet('faltantes.0.nombreInsumo', 'Leche cruda')
            ->assertSet('mostrarFormulario', true)
            ->assertSee('role="dialog"', false);

        $this->assertDatabaseCount('producciones_derivado', 0);
    }

    public function test_anular_repone_el_stock_consumido(): void
    {
        $insumo = InsumoLacteo::factory()->create(['cantidad_disponible' => 100.0]);
        $receta = app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: 'Queso fresco',
            categoria: CategoriaProductoDerivado::QUESO,
            tiempoPreparacionMinutos: 30,
            tiempoProcesoMinutos: 60,
            temperaturaConservacion: '2-6 °C',
            ingredientes: [['insumoId' => $insumo->id, 'cantidad' => 5.0]],
        );

        $test = Livewire::actingAs($this->productor())
            ->test(Index::class)
            ->call('nuevo')
            ->set('lineas.0.recetaId', $receta->id)
            ->set('lineas.0.cantidadUnidades', '2')
            ->set('codigoLote', 'LOTE-003')
            ->set('fechaProduccion', now()->format('Y-m-d'))
            ->call('guardar');

        $produccion = ProduccionDerivado::where('codigo_lote', 'LOTE-003')->firstOrFail();
        $detalle = $produccion->detalle()->firstOrFail();

        $test->call('anular', $produccion->id, $detalle->id)->assertHasNoErrors();

        $this->assertTrue((bool) $detalle->refresh()->anulada);
        $this->assertSame(100.0, (float) $insumo->refresh()->cantidad_disponible);
    }

    public function test_la_ruta_crear_antigua_redirige_al_listado_con_el_modal_abierto(): void
    {
        $this->actingAs($this->productor());

        $this->get(route('produccion-derivados.crear'))
            ->assertRedirect(route('produccion-derivados.index', ['crear' => 1]));

        $this->get(route('produccion-derivados.index', ['crear' => 1]))
            ->assertOk()
            ->assertSee('role="dialog"', false)
            ->assertSee('Nueva producción');
    }

    public function test_rol_no_autorizado_recibe_403(): void
    {
        $this->actingAs(Usuario::factory()->acopiador()->create());

        $this->get(route('produccion-derivados.index'))->assertForbidden();
        $this->get(route('produccion-derivados.crear'))->assertForbidden();
    }
}
