<?php

declare(strict_types=1);

namespace Tests\Feature\Recetas;

use App\Application\InsumosLacteos\DarDeBajaInsumo;
use App\Application\InsumosLacteos\ReactivarInsumo;
use App\Domain\Enums\RolUsuario;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Livewire\Recetas\Index;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SelectorInsumosFormularioTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_selector_de_ingredientes_no_incluye_insumos_dados_de_baja(): void
    {
        $this->actingAs(Usuario::factory()->create(['rol' => RolUsuario::PRODUCTOR_LACTEOS]));

        InsumoLacteo::factory()->create(['nombre_insumo' => 'Leche fresca']);
        InsumoLacteo::factory()->create(['nombre_insumo' => 'Cuajo descontinuado', 'activo' => false]);

        Livewire::test(Index::class)
            ->call('nuevo')
            ->assertSee('Leche fresca')
            ->assertDontSee('Cuajo descontinuado');
    }

    public function test_el_selector_vuelve_a_incluir_un_insumo_reactivado(): void
    {
        $usuario = Usuario::factory()->create(['rol' => RolUsuario::PRODUCTOR_LACTEOS]);
        $this->actingAs($usuario);

        $insumo = InsumoLacteo::factory()->create(['nombre_insumo' => 'Fermento láctico', 'activo' => false]);

        Livewire::test(Index::class)->call('nuevo')->assertDontSee('Fermento láctico');

        app(ReactivarInsumo::class)->ejecutar($insumo->id, $usuario->id);

        Livewire::test(Index::class)->call('nuevo')->assertSee('Fermento láctico');
    }

    public function test_dar_de_baja_un_insumo_lo_quita_del_selector_de_ingredientes(): void
    {
        $usuario = Usuario::factory()->create(['rol' => RolUsuario::PRODUCTOR_LACTEOS]);
        $this->actingAs($usuario);

        $insumo = InsumoLacteo::factory()->create(['nombre_insumo' => 'Sal industrial', 'cantidad_disponible' => 0.0]);

        Livewire::test(Index::class)->call('nuevo')->assertSee('Sal industrial');

        app(DarDeBajaInsumo::class)->ejecutar($insumo->id, $usuario->id);

        Livewire::test(Index::class)->call('nuevo')->assertDontSee('Sal industrial');
    }
}
