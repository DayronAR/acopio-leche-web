<?php

declare(strict_types=1);

namespace Tests\Feature\Rutas;

use App\Domain\Enums\RolUsuario;
use App\Domain\Enums\TipoCentroAcopio;
use App\Infrastructure\Persistence\Eloquent\Acopiador;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio;
use App\Infrastructure\Persistence\Eloquent\ParadaRuta;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use App\Infrastructure\Persistence\Eloquent\RutaAcopio;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Livewire\Rutas\Index as RutasIndex;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Crear una ruta desde el modal de RutasIndex. Incluye la regresión del bug de producción: los
 * campos "Nombre de la ruta" y "Fecha" llegaban al navegador como <x-input> sin compilar
 * (llevaban @disabled(...) dentro de la etiqueta del componente, que Blade no soporta ahí), así
 * que el formulario se enviaba sin esos datos y tampoco mostraba el error de validación.
 */
class CrearRutaDesdePantallaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]));
    }

    public function test_crear_ruta_con_datos_validos_la_guarda_y_aparece_en_el_listado(): void
    {
        $acopiador = Acopiador::factory()->create();
        $centro = CentroAcopio::factory()->create(['tipo_centro' => TipoCentroAcopio::CENTRO_SECTOR]);
        $proveedor = Proveedor::factory()->create();

        Livewire::test(RutasIndex::class)
            ->call('nuevo')
            ->set('nombre', 'Ruta Sector Norte')
            ->set('acopiadorId', $acopiador->id)
            ->set('centroSectorId', $centro->id)
            ->set('fecha', now()->addDay()->format('Y-m-d'))
            ->set('proveedorParaAgregar', $proveedor->id)
            ->call('agregarParada')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('mostrarFormulario', false)
            ->assertSee('Ruta Sector Norte');

        $ruta = RutaAcopio::where('nombre', 'Ruta Sector Norte')->firstOrFail();
        $this->assertSame($acopiador->id, $ruta->acopiador_id);
        $this->assertSame($centro->id, $ruta->centro_sector_id);
        $this->assertSame(now()->addDay()->format('Y-m-d'), $ruta->fecha->format('Y-m-d'));
        $this->assertSame(
            [$proveedor->id],
            ParadaRuta::where('ruta_acopio_id', $ruta->id)->pluck('proveedor_id')->all(),
        );
    }

    public function test_guardar_con_el_formulario_vacio_no_crea_la_ruta_y_muestra_los_errores_en_el_modal(): void
    {
        Livewire::test(RutasIndex::class)
            ->call('nuevo')
            ->set('fecha', '')
            ->call('guardar')
            ->assertHasErrors(['nombre', 'acopiadorId', 'centroSectorId', 'fecha', 'paradas'])
            ->assertSet('mostrarFormulario', true)
            ->assertSee('El campo nombre de la ruta es obligatorio.')
            ->assertSee('El campo acopiador es obligatorio.')
            ->assertSee('El campo centro de sector es obligatorio.')
            ->assertSee('El campo fecha es obligatorio.')
            ->assertSee('Agrega al menos un proveedor a la ruta.');

        $this->assertSame(0, RutaAcopio::count());
    }

    public function test_el_modal_de_nueva_ruta_renderiza_nombre_y_fecha_como_inputs_reales(): void
    {
        Livewire::test(RutasIndex::class)
            ->call('nuevo')
            ->assertDontSeeHtml('<x-input')
            ->assertSeeHtml('type="text" wire:model="nombre"')
            ->assertSeeHtml('type="date" wire:model.live="fecha"')
            ->assertDontSeeHtml('disabled="disabled"');
    }

    public function test_en_modo_ver_nombre_y_fecha_quedan_deshabilitados(): void
    {
        $ruta = RutaAcopio::create([
            'nombre' => 'Ruta Sector Sur',
            'acopiador_id' => Acopiador::factory()->create()->id,
            'centro_sector_id' => CentroAcopio::factory()->create()->id,
            'fecha' => now()->addDay()->format('Y-m-d'),
        ]);

        Livewire::test(RutasIndex::class)
            ->call('ver', $ruta->id)
            ->assertSeeHtml('wire:model="nombre" placeholder="Ruta Sector Norte - Lunes" disabled="disabled"')
            ->assertSeeHtml('wire:model.live="fecha" disabled="disabled"');
    }
}
