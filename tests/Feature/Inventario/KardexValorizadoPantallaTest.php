<?php

declare(strict_types=1);

namespace Tests\Feature\Inventario;

use App\Application\Inventario\ConsultarKardex;
use App\Application\ProduccionDerivados\AnularProduccionDerivado;
use App\Application\ProduccionDerivados\RegistrarProduccionDerivado;
use App\Application\ProductosVenta\GuardarProductoVenta;
use App\Application\Recetas\GuardarReceta;
use App\Domain\Enums\CategoriaProductoDerivado;
use App\Domain\Enums\RolUsuario;
use App\Domain\Enums\TipoAfectacionIgv;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\MovimientoInsumo;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class KardexValorizadoPantallaTest extends TestCase
{
    use RefreshDatabase;

    public function test_kardex_de_un_producto_y_su_insumo_tras_producir_y_anular(): void
    {
        $admin = Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]);
        $insumo = InsumoLacteo::factory()->create(['cantidad_disponible' => 100.0, 'precio_por_unidad' => 2.0]);
        MovimientoInsumo::forceCreate([
            'id' => (string) Str::uuid(), 'insumo_id' => $insumo->id, 'tipo' => 'INGRESO',
            'cantidad' => 100, 'precio_unitario' => 2.0, 'fecha' => now()->subDay(),
        ]);
        $receta = app(GuardarReceta::class)->ejecutar(
            id: null, nombreProducto: 'Queso', categoria: CategoriaProductoDerivado::QUESO,
            tiempoPreparacionMinutos: 10, tiempoProcesoMinutos: 10, temperaturaConservacion: '4',
            ingredientes: [['insumoId' => $insumo->id, 'cantidad' => 5.0]],
        );
        $producto = app(GuardarProductoVenta::class)->ejecutar($receta->id, 30.0, 25.0, 5, TipoAfectacionIgv::GRAVADO);

        $produccion = app(RegistrarProduccionDerivado::class)->ejecutar(
            [['recetaId' => $receta->id, 'cantidadUnidades' => 4]], 'L-1', now()->toImmutable(), $admin->id, null,
        );
        app(RegistrarProduccionDerivado::class)->ejecutar(
            [['recetaId' => $receta->id, 'cantidadUnidades' => 2]], 'L-2', now()->toImmutable(), $admin->id, null,
        );
        app(AnularProduccionDerivado::class)->ejecutar($produccion->id, $produccion->detalle[0]->id, now()->toImmutable());

        $kProducto = app(ConsultarKardex::class)->deProducto($producto->id, null, null);
        // Cada unidad cuesta 5 × S/ 2.00 = S/ 10.00; quedan las 2 de L-2.
        $this->assertSame(10.0, $kProducto->lineas[0]->entradaCostoUnitario);
        $this->assertSame(2.0, $kProducto->saldoFinalCantidad);
        $this->assertSame(20.0, $kProducto->saldoFinalTotal);

        $kInsumo = app(ConsultarKardex::class)->deInsumo($insumo->id, null, null, 2.0);
        // 100 − 20 − 10 + 20 (anulación) = 90 a S/ 2.00.
        $this->assertSame(90.0, $kInsumo->saldoFinalCantidad);
        $this->assertSame(180.0, $kInsumo->saldoFinalTotal);

        $this->actingAs($admin)
            ->get(route('inventario.kardex', ['articulo' => 'producto:'.$producto->id, 'desde' => now()->subMonth()->format('Y-m-d')]))
            ->assertOk()
            ->assertSee('Anulación de producción')
            ->assertSee('Lote L-2')
            ->assertDontSee('no coincide con el stock');
    }
}
