<?php

declare(strict_types=1);

namespace Tests\Feature\Recetas;

use App\Application\ProductosVenta\GuardarProductoVenta;
use App\Application\Recetas\GuardarReceta;
use App\Application\Ventas\RegistrarVenta;
use App\Domain\Enums\CategoriaProductoDerivado;
use App\Domain\Enums\RolUsuario;
use App\Domain\Enums\TipoAfectacionIgv;
use App\Domain\Repositories\ProductoVentaRepositorio;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\LineaVenta;
use App\Infrastructure\Persistence\Eloquent\ProductoVenta;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Infrastructure\Persistence\Eloquent\Venta;
use App\Livewire\Recetas\Ficha;
use Database\Seeders\SeriesComprobanteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Cambio pedido desde la web (2026-09-21): editar el precio de venta de una receta desde su
 * ficha, sin mover el precio de ProductoVenta (sigue siendo la única fuente de verdad) y sin
 * alterar ventas ya registradas (precio congelado, ver App\Domain\VentaLinea).
 */
class EditarPrecioDesdeFichaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SeriesComprobanteSeeder::class);
    }

    private function crearRecetaConProductoConfigurado(): array
    {
        $insumo = InsumoLacteo::factory()->create(['precio_por_unidad' => 1.0]);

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

        return ['recetaId' => $receta->id, 'quesoId' => $queso->id];
    }

    public function test_editar_precio_desde_la_receta_se_guarda_en_el_producto_venta(): void
    {
        ['recetaId' => $recetaId, 'quesoId' => $quesoId] = $this->crearRecetaConProductoConfigurado();
        $this->actingAs(Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]));

        Livewire::test(Ficha::class, ['receta' => $recetaId])
            ->set('precioUnitario', '15.00')
            ->set('precioMayorista', '11.00')
            ->set('cantidadMinimaMayorista', '4')
            ->call('guardarPrecio')
            ->assertHasNoErrors();

        $producto = ProductoVenta::find($quesoId);
        $this->assertSame(15.00, (float) $producto->precio_unitario);
        $this->assertSame(11.00, (float) $producto->precio_mayorista);
        $this->assertSame(4, $producto->cantidad_minima_mayorista);

        // Aparece igual en Productos de venta (misma fuente de datos, sin duplicar).
        $this->get(route('productos-venta.index'))->assertOk()->assertSee('15');
    }

    public function test_mayorista_mayor_o_igual_al_unitario_muestra_error_y_no_guarda(): void
    {
        ['recetaId' => $recetaId, 'quesoId' => $quesoId] = $this->crearRecetaConProductoConfigurado();
        $this->actingAs(Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]));

        Livewire::test(Ficha::class, ['receta' => $recetaId])
            ->set('precioUnitario', '10.00')
            ->set('precioMayorista', '10.00')
            ->call('guardarPrecio')
            ->assertHasErrors('precioUnitario');

        $producto = ProductoVenta::find($quesoId);
        $this->assertSame(12.00, (float) $producto->precio_unitario); // sin cambios
    }

    public function test_receta_sin_producto_vinculado_muestra_el_formulario_para_configurarlo(): void
    {
        $insumo = InsumoLacteo::factory()->create(['precio_por_unidad' => 1.0]);
        $receta = app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: 'Receta sin producto',
            categoria: CategoriaProductoDerivado::OTRO,
            tiempoPreparacionMinutos: 10,
            tiempoProcesoMinutos: 10,
            temperaturaConservacion: 'Ambiente',
            ingredientes: [['insumoId' => $insumo->id, 'cantidad' => 1.0]],
        );
        $this->actingAs(Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]));

        Livewire::test(Ficha::class, ['receta' => $receta->id])
            ->assertSee('Sin precio de venta configurado todavía')
            ->assertSee('Configurar precio de venta')
            ->set('precioUnitario', '9.00')
            ->set('precioMayorista', '7.00')
            ->set('cantidadMinimaMayorista', '3')
            ->set('tipoAfectacionIgv', 'GRAVADO')
            ->call('guardarPrecio')
            ->assertHasNoErrors();

        $producto = ProductoVenta::where('receta_id', $receta->id)->firstOrFail();
        $this->assertSame(9.00, (float) $producto->precio_unitario);
        $this->assertSame('Receta sin producto', $producto->nombre);
    }

    public function test_venta_anterior_conserva_su_precio_tras_el_cambio(): void
    {
        ['recetaId' => $recetaId, 'quesoId' => $quesoId] = $this->crearRecetaConProductoConfigurado();
        $admin = Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]);
        $this->actingAs($admin);

        app(ProductoVentaRepositorio::class)->guardar(
            app(ProductoVentaRepositorio::class)->buscarPorId($quesoId)->conStockPropio(10),
        );

        $venta = app(RegistrarVenta::class)->ejecutar(
            tipoDocumentoCliente: null,
            numeroDocumentoCliente: null,
            nombreCliente: null,
            direccionCliente: null,
            lineas: [['productoVentaId' => $quesoId, 'cantidad' => 2]],
            fecha: now()->toImmutable(),
            usuarioId: $admin->id,
        );
        $this->assertSame(24.00, $venta->total); // 2 x 12.00

        Livewire::test(Ficha::class, ['receta' => $recetaId])
            ->set('precioUnitario', '20.00')
            ->set('precioMayorista', '15.00')
            ->set('cantidadMinimaMayorista', '5')
            ->call('guardarPrecio')
            ->assertHasNoErrors();

        $linea = LineaVenta::where('venta_id', $venta->id)->firstOrFail();
        $this->assertSame(12.00, (float) $linea->precio_aplicado);
        $this->assertSame(24.00, (float) $linea->subtotal);
        $this->assertSame(24.00, (float) Venta::find($venta->id)->total);
    }

    public function test_un_productor_lacteos_ve_los_precios_pero_no_los_campos_editables_y_no_puede_guardar(): void
    {
        ['recetaId' => $recetaId, 'quesoId' => $quesoId] = $this->crearRecetaConProductoConfigurado();
        $this->actingAs(Usuario::factory()->create(['rol' => RolUsuario::PRODUCTOR_LACTEOS]));

        Livewire::test(Ficha::class, ['receta' => $recetaId])
            ->assertSee('S/ 12.00') // sigue viendo el precio, de solo lectura
            ->assertDontSee('Editar precio de venta');

        // Livewire::test() desactiva el manejo de excepciones de Laravel para la petición interna
        // y expone el resultado como una respuesta no-OK (no como una excepción de PHP) — por
        // eso se verifica con assertForbidden(), no con expectException().
        Livewire::test(Ficha::class, ['receta' => $recetaId])
            ->set('precioUnitario', '99.00')
            ->set('precioMayorista', '50.00')
            ->set('cantidadMinimaMayorista', '5')
            ->call('guardarPrecio')
            ->assertForbidden();

        $this->assertSame(12.00, (float) ProductoVenta::find($quesoId)->precio_unitario); // sin cambios
    }
}
