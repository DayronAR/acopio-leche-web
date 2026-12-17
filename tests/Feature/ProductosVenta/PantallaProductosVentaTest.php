<?php

declare(strict_types=1);

namespace Tests\Feature\ProductosVenta;

use App\Application\ProductosVenta\GuardarProductoVenta;
use App\Application\Recetas\GuardarReceta;
use App\Domain\Enums\CategoriaProductoDerivado;
use App\Domain\Enums\RolUsuario;
use App\Domain\Enums\TipoAfectacionIgv;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Livewire\ProductosVenta\Index;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Productos de venta es ahora solo de consulta (ver App\Livewire\Recetas\Ficha para la edición
 * de precio, que crea/actualiza el producto vinculado a la receta).
 */
class PantallaProductosVentaTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Usuario
    {
        return Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]);
    }

    public function test_muestra_los_productos_con_su_receta_stock_y_precio(): void
    {
        $insumo = InsumoLacteo::factory()->create();
        $receta = app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: 'Queso fresco',
            categoria: CategoriaProductoDerivado::QUESO,
            tiempoPreparacionMinutos: 30,
            tiempoProcesoMinutos: 60,
            temperaturaConservacion: '2-6 °C',
            ingredientes: [['insumoId' => $insumo->id, 'cantidad' => 1.0]],
        );
        app(GuardarProductoVenta::class)->ejecutar(
            recetaId: $receta->id,
            precioUnitario: 10.0,
            precioMayorista: 8.0,
            cantidadMinimaMayorista: 5,
            tipoAfectacionIgv: TipoAfectacionIgv::GRAVADO,
        );

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->assertSee('Queso fresco')
            ->assertSee('S/ 10.00')
            ->assertSee('S/ 8.00')
            ->assertSee('Configurado');
    }

    public function test_sin_productos_muestra_mensaje_vacio(): void
    {
        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->assertSee('Sin productos de venta todavía');
    }

    public function test_solo_administrador_puede_acceder(): void
    {
        $this->actingAs(Usuario::factory()->acopiador()->create());

        $this->get(route('productos-venta.index'))->assertForbidden();
    }
}
