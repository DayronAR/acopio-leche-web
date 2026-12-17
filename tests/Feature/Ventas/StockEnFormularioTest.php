<?php

declare(strict_types=1);

namespace Tests\Feature\Ventas;

use App\Application\ProductosVenta\GuardarProductoVenta;
use App\Application\Recetas\GuardarReceta;
use App\Domain\Enums\CategoriaProductoDerivado;
use App\Domain\Enums\EstadoProductoVenta;
use App\Domain\Enums\RolUsuario;
use App\Domain\Enums\TipoAfectacionIgv;
use App\Domain\Enums\UnidadMedida;
use App\Domain\ProductoVenta as ProductoVentaDominio;
use App\Domain\Repositories\ProductoVentaRepositorio;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Livewire\Ventas\Formulario;
use Database\Seeders\SeriesComprobanteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Cambio pedido desde la web (2026-09-21): el formulario de venta dejaba agregar un producto sin
 * stock y fallaba recién al confirmar. Ahora:
 * - el selector deshabilita PENDIENTE_CONFIGURACION y CONFIGURADO con stock 0, con su etiqueta;
 * - agregar el mismo producto dos veces FUSIONA en una sola línea (nunca dos filas del mismo
 *   producto) y la cantidad TOTAL fusionada es la que decide el precio unitario/mayorista.
 */
class StockEnFormularioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SeriesComprobanteSeeder::class);
        $this->actingAs(Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]));
    }

    /** Queso: precio unitario 12.00, mayorista 10.00 desde 5 unidades. */
    private function configurarQuesoConStock(int $stock): string
    {
        $insumo = InsumoLacteo::factory()->create(['cantidad_disponible' => 1000.0]);

        $receta = app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: 'Queso fresco',
            categoria: CategoriaProductoDerivado::QUESO,
            tiempoPreparacionMinutos: 30,
            tiempoProcesoMinutos: 60,
            temperaturaConservacion: '2-6 °C',
            ingredientes: [['insumoId' => $insumo->id, 'cantidad' => 1.0]],
        );

        $queso = app(GuardarProductoVenta::class)->ejecutar(
            recetaId: $receta->id,
            precioUnitario: 12.00,
            precioMayorista: 10.00,
            cantidadMinimaMayorista: 5,
            tipoAfectacionIgv: TipoAfectacionIgv::GRAVADO,
        );

        app(ProductoVentaRepositorio::class)->guardar(
            app(ProductoVentaRepositorio::class)->buscarPorId($queso->id)->conStockPropio($stock),
        );

        return $queso->id;
    }

    /** Un producto recién creado (sin precio configurado todavía), para probar el estado PENDIENTE_CONFIGURACION. */
    private function configurarProductoPendiente(): string
    {
        $insumo = InsumoLacteo::factory()->create();

        $receta = app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: 'Yogurt sin precio',
            categoria: CategoriaProductoDerivado::YOGUR,
            tiempoPreparacionMinutos: 0,
            tiempoProcesoMinutos: 0,
            temperaturaConservacion: 'Refrigerada',
            ingredientes: [['insumoId' => $insumo->id, 'cantidad' => 1.0]],
        );

        $producto = new ProductoVentaDominio(
            id: (string) Str::uuid(),
            nombre: $receta->nombreProducto,
            unidadMedida: UnidadMedida::UNIDAD,
            estado: EstadoProductoVenta::PENDIENTE_CONFIGURACION,
            recetaId: $receta->id,
            stockPropio: 0,
            precioUnitario: null,
            precioMayorista: null,
            cantidadMinimaMayorista: null,
            tipoAfectacionIgv: null,
        );

        app(ProductoVentaRepositorio::class)->guardar($producto);

        return $producto->id;
    }

    public function test_producto_con_stock_cero_aparece_deshabilitado_y_no_se_puede_agregar(): void
    {
        $quesoId = $this->configurarQuesoConStock(0);

        Livewire::test(Formulario::class)
            ->assertSee('No disponible (stock: 0)')
            ->set('productoParaAgregar', $quesoId)
            ->set('cantidadParaAgregar', '1')
            ->call('agregarLinea')
            ->assertHasErrors('cantidadParaAgregar');

        Livewire::test(Formulario::class)->assertSet('lineas', []);
    }

    public function test_producto_pendiente_de_configurar_aparece_deshabilitado(): void
    {
        $this->configurarProductoPendiente();

        Livewire::test(Formulario::class)->assertSee('Pendiente de configurar');
    }

    public function test_fusionar_dos_agregados_del_mismo_producto_usa_el_precio_de_la_cantidad_total(): void
    {
        $quesoId = $this->configurarQuesoConStock(5);

        $componente = Livewire::test(Formulario::class)
            ->set('productoParaAgregar', $quesoId)
            ->set('cantidadParaAgregar', '3')
            ->call('agregarLinea')
            ->assertHasNoErrors()
            ->assertSet('lineasCalculadas.0.cantidad', 3)
            ->assertSet('lineasCalculadas.0.precioAplicado', 12.0)
            ->assertSet('lineasCalculadas.0.subtotal', 36.0);

        // Intentar 3 más (3+3=6 > 5): rechazado, informa lo que realmente queda (5-3=2).
        $componente
            ->set('productoParaAgregar', $quesoId)
            ->set('cantidadParaAgregar', '3')
            ->call('agregarLinea')
            ->assertHasErrors('cantidadParaAgregar')
            ->assertSee('Disponible: 2');

        // Sigue habiendo una sola línea, sin cambios.
        $componente->assertCount('lineas', 1)
            ->assertSet('lineasCalculadas.0.cantidad', 3);

        // Agregar 2 más (3+2=5, alcanza): se fusiona en la MISMA línea, precio mayorista sobre el
        // total de 5, no sobre cada parte por separado.
        $componente
            ->set('productoParaAgregar', $quesoId)
            ->set('cantidadParaAgregar', '2')
            ->call('agregarLinea')
            ->assertHasNoErrors()
            ->assertCount('lineas', 1)
            ->assertSet('lineasCalculadas.0.cantidad', 5)
            ->assertSet('lineasCalculadas.0.precioAplicado', 10.0)
            ->assertSet('lineasCalculadas.0.tipoPrecio', 'Mayorista')
            ->assertSet('lineasCalculadas.0.subtotal', 50.0)
            ->assertSet('total', 50.0);
    }

    public function test_stock_suficiente_agrega_normal(): void
    {
        $quesoId = $this->configurarQuesoConStock(10);

        Livewire::test(Formulario::class)
            ->set('productoParaAgregar', $quesoId)
            ->set('cantidadParaAgregar', '4')
            ->call('agregarLinea')
            ->assertHasNoErrors()
            ->assertCount('lineas', 1)
            ->assertSet('lineasCalculadas.0.cantidad', 4)
            ->assertSet('lineasCalculadas.0.alcanza', true);
    }
}
