<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Application\ProduccionDerivados\RegistrarProduccionDerivado;
use App\Application\ProductosVenta\GuardarProductoVenta;
use App\Application\Recetas\GuardarReceta;
use App\Domain\Enums\CategoriaProductoDerivado;
use App\Domain\Enums\RolUsuario;
use App\Domain\Enums\TipoAfectacionIgv;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InventarioApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_administrador_ve_insumos_productos_y_producciones(): void
    {
        $admin = Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]);
        $insumo = InsumoLacteo::factory()->create(['nombre_insumo' => 'Leche cruda', 'cantidad_disponible' => 50.0, 'precio_por_unidad' => 1.7]);
        $receta = app(GuardarReceta::class)->ejecutar(
            id: null, nombreProducto: 'Queso fresco', categoria: CategoriaProductoDerivado::QUESO,
            tiempoPreparacionMinutos: 10, tiempoProcesoMinutos: 10, temperaturaConservacion: '4',
            ingredientes: [['insumoId' => $insumo->id, 'cantidad' => 5.0]],
        );
        app(GuardarProductoVenta::class)->ejecutar($receta->id, 30.0, 25.0, 5, TipoAfectacionIgv::GRAVADO);
        app(RegistrarProduccionDerivado::class)->ejecutar(
            [['recetaId' => $receta->id, 'cantidadUnidades' => 3]], 'L-7', now()->toImmutable(), $admin->id, null,
        );
        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/inventario')
            ->assertOk()
            ->assertJsonPath('insumos.0.nombre', 'Leche cruda')
            ->assertJsonPath('insumos.0.stock', '35.0000')
            ->assertJsonPath('productos.0.nombre', 'Queso fresco')
            ->assertJsonPath('productos.0.stock', 3)
            ->assertJsonPath('productos.0.vendible', true)
            ->assertJsonPath('producciones.0.codigo_lote', 'L-7')
            ->assertJsonPath('producciones.0.lineas.0.unidades', 3)
            ->assertJsonPath('producciones.0.lineas.0.anulada', false);
    }

    public function test_otro_rol_no_tiene_acceso(): void
    {
        Sanctum::actingAs(Usuario::factory()->acopiador()->create());

        $this->getJson('/api/v1/inventario')->assertForbidden();
    }
}
