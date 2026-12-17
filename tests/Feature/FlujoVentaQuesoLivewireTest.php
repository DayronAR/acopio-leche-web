<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Application\InsumosLacteos\CrearInsumoLacteo;
use App\Application\ProduccionDerivados\RegistrarProduccionDerivado;
use App\Application\ProductosVenta\GuardarProductoVenta;
use App\Application\Recetas\GuardarReceta;
use App\Domain\Enums\CategoriaProductoDerivado;
use App\Domain\Enums\TipoAfectacionIgv;
use App\Domain\Enums\TipoComprobante;
use App\Domain\Enums\UnidadMedida;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\LineaVenta;
use App\Infrastructure\Persistence\Eloquent\ProduccionDerivado;
use App\Infrastructure\Persistence\Eloquent\ProductoVenta;
use App\Infrastructure\Persistence\Eloquent\Receta;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Infrastructure\Persistence\Eloquent\Venta as VentaEloquent;
use App\Livewire\ProduccionDerivados\Index as ProduccionDerivadosIndex;
use App\Livewire\Recetas\Index as RecetasIndex;
use App\Livewire\Ventas\Formulario as VentaFormulario;
use App\Livewire\Ventas\Index as VentasIndex;
use Database\Seeders\SeriesComprobanteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * SOLO DE PRUEBA (no toca código de producción). Repite los pasos 2 (receta), 4 (producción),
 * 5 (venta) y 8 (anular) del flujo de tests/Feature/FlujoVentaQuesoTest, pero a través de las
 * pantallas Livewire reales (Livewire::test) en vez de los casos de uso directos — así queda
 * probado que el formulario llena los datos y llama al caso de uso correctamente, no solo que el
 * caso de uso funciona en aislado.
 *
 * Los pasos 1 (insumos) y 3 (productos de venta) NO están en el alcance pedido para esta fase;
 * se arman con los casos de uso directos como prerrequisito. "Leche fresca" ya no es un producto
 * de origen=INSUMO especial: es una receta más (1 litro de leche cruda por unidad, ver CAMBIO 2)
 * — su producción también se arma con el caso de uso directo, fuera del alcance de esta fase.
 */
class FlujoVentaQuesoLivewireTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $admin;

    private string $lecheCrudaId;

    private string $cuajoId;

    private string $salId;

    private string $cloruroId;

    private string $quesoId;

    private string $lecheFrescaId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SeriesComprobanteSeeder::class);

        $this->admin = Usuario::factory()->create();
        $this->actingAs($this->admin);

        $this->lecheCrudaId = app(CrearInsumoLacteo::class)->ejecutar(
            nombreInsumo: 'Leche cruda',
            unidadMedida: UnidadMedida::LITRO,
            precioPorUnidad: 1.70,
            stockMinimo: 10,
            cantidadInicial: 100,
        )->id;
        $this->cuajoId = app(CrearInsumoLacteo::class)->ejecutar(
            nombreInsumo: 'Cuajo en polvo',
            unidadMedida: UnidadMedida::GRAMO,
            precioPorUnidad: 0.80,
            stockMinimo: 5,
            cantidadInicial: 50,
        )->id;
        $this->salId = app(CrearInsumoLacteo::class)->ejecutar(
            nombreInsumo: 'Sal',
            unidadMedida: UnidadMedida::GRAMO,
            precioPorUnidad: 0.01,
            stockMinimo: 50,
            cantidadInicial: 500,
        )->id;
        $this->cloruroId = app(CrearInsumoLacteo::class)->ejecutar(
            nombreInsumo: 'Cloruro de calcio',
            unidadMedida: UnidadMedida::GRAMO,
            precioPorUnidad: 0.05,
            stockMinimo: 10,
            cantidadInicial: 100,
        )->id;
    }

    public function test_flujo_por_pantallas_receta_produccion_venta_y_anulacion(): void
    {
        // ---------------------------------------------------------------
        // Paso 2 (Livewire): crear la receta "Queso fresco" desde el formulario.
        // ---------------------------------------------------------------
        $recetasTest = Livewire::test(RecetasIndex::class)
            ->call('nuevo')
            ->set('nombreProducto', 'Queso fresco')
            ->set('categoria', CategoriaProductoDerivado::QUESO->value)
            ->set('tiempoPreparacionMinutos', '30')
            ->set('tiempoProcesoMinutos', '60')
            ->set('temperaturaConservacion', '2-6 °C')
            ->set('insumoParaAgregar', $this->lecheCrudaId)
            ->set('cantidadParaAgregar', '2.5')
            ->call('agregarIngrediente')
            ->assertHasNoErrors()
            ->set('insumoParaAgregar', $this->cuajoId)
            ->set('cantidadParaAgregar', '0.5')
            ->call('agregarIngrediente')
            ->assertHasNoErrors()
            ->set('insumoParaAgregar', $this->salId)
            ->set('cantidadParaAgregar', '5')
            ->call('agregarIngrediente')
            ->assertHasNoErrors()
            ->set('insumoParaAgregar', $this->cloruroId)
            ->set('cantidadParaAgregar', '1')
            ->call('agregarIngrediente')
            ->assertHasNoErrors()
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('mostrarFormulario', false);

        $recetasTest->assertSee('Receta guardada correctamente.');

        $receta = Receta::where('nombre_producto', 'Queso fresco')->firstOrFail();
        $this->assertCount(4, $receta->ingredientes);

        // "Leche fresca": receta 1:1 con leche cruda, y productos de venta (fuera del alcance de
        // esta fase: casos de uso directos).
        $recetaLecheFresca = app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: 'Leche fresca',
            categoria: CategoriaProductoDerivado::OTRO,
            tiempoPreparacionMinutos: 0,
            tiempoProcesoMinutos: 0,
            temperaturaConservacion: 'Refrigerada',
            ingredientes: [['insumoId' => $this->lecheCrudaId, 'cantidad' => 1.0]],
        );

        $this->quesoId = app(GuardarProductoVenta::class)->ejecutar(
            recetaId: $receta->id,
            precioUnitario: 12.00,
            precioMayorista: 10.00,
            cantidadMinimaMayorista: 5,
            tipoAfectacionIgv: TipoAfectacionIgv::GRAVADO,
        )->id;
        $this->lecheFrescaId = app(GuardarProductoVenta::class)->ejecutar(
            recetaId: $recetaLecheFresca->id,
            precioUnitario: 2.50,
            precioMayorista: 2.20,
            cantidadMinimaMayorista: 10,
            tipoAfectacionIgv: TipoAfectacionIgv::EXONERADO,
        )->id;

        // ---------------------------------------------------------------
        // Paso 4 (Livewire): registrar la producción de 10 quesos desde el formulario.
        // ---------------------------------------------------------------
        $produccionTest = Livewire::test(ProduccionDerivadosIndex::class)
            ->call('nuevo')
            ->set('lineas.0.recetaId', $receta->id)
            ->set('lineas.0.cantidadUnidades', '10')
            ->assertSet('requerimientos.0.alcanza', true) // vista previa en vivo, misma fórmula que el registro real
            ->set('codigoLote', 'LOTE-001')
            ->set('fechaProduccion', now()->format('Y-m-d'))
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('mostrarFormulario', false);

        $produccionTest->assertSee('Producción registrada correctamente');

        $produccion = ProduccionDerivado::where('codigo_lote', 'LOTE-001')->firstOrFail();
        $detalle = $produccion->detalle()->firstOrFail();
        $this->assertSame(10, $detalle->cantidad_unidades_producidas);
        $this->assertSame(47.50, $detalle->costo_total);
        $this->assertSame(10, ProductoVenta::find($this->quesoId)->stock_propio);
        $this->assertSame(75.0, (float) InsumoLacteo::find($this->lecheCrudaId)->cantidad_disponible);
        $this->assertSame(45.0, (float) InsumoLacteo::find($this->cuajoId)->cantidad_disponible);
        $this->assertSame(450.0, (float) InsumoLacteo::find($this->salId)->cantidad_disponible);
        $this->assertSame(90.0, (float) InsumoLacteo::find($this->cloruroId)->cantidad_disponible);

        // Producción de 50 L de "Leche fresca" (fuera del alcance de esta fase: caso de uso directo).
        app(RegistrarProduccionDerivado::class)->ejecutar(
            lineas: [['recetaId' => $recetaLecheFresca->id, 'cantidadUnidades' => 50]],
            codigoLote: 'LOTE-LECHE-001',
            fechaProduccion: now()->toImmutable(),
            responsableId: $this->admin->id,
            observaciones: null,
        );

        $this->assertSame(25.0, (float) InsumoLacteo::find($this->lecheCrudaId)->cantidad_disponible);
        $this->assertSame(50, ProductoVenta::find($this->lecheFrescaId)->stock_propio);

        // ---------------------------------------------------------------
        // Paso 5 (Livewire): registrar la Venta 1 (BOLETA, cliente varios) desde el formulario.
        // ---------------------------------------------------------------
        Livewire::test(VentaFormulario::class)
            ->set('productoParaAgregar', $this->quesoId)
            ->set('cantidadParaAgregar', '3')
            ->call('agregarLinea')
            ->assertHasNoErrors()
            ->assertSet('lineasCalculadas.0.subtotal', 36.0)
            ->assertSet('lineasCalculadas.0.alcanza', true)
            ->set('productoParaAgregar', $this->lecheFrescaId)
            ->set('cantidadParaAgregar', '4')
            ->call('agregarLinea')
            ->assertHasNoErrors()
            ->assertSet('lineasCalculadas.1.subtotal', 10.0)
            ->assertSet('total', 46.0)
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertRedirect(route('ventas.index'));

        $this->assertSame('Venta registrada correctamente. Total: S/ 46.00', session('mensaje'));

        $venta1 = VentaEloquent::where('correlativo', 1)->where('tipo_comprobante', 'BOLETA')->firstOrFail();
        $this->assertSame(46.00, (float) $venta1->total);
        $this->assertSame(TipoComprobante::BOLETA->value, $venta1->tipo_comprobante->value);
        $this->assertSame('B001', $venta1->serie);
        $this->assertSame(7, ProductoVenta::find($this->quesoId)->stock_propio);
        $this->assertSame(46, ProductoVenta::find($this->lecheFrescaId)->stock_propio);
        $this->assertSame(25.0, (float) InsumoLacteo::find($this->lecheCrudaId)->cantidad_disponible);

        $lineaQueso1 = LineaVenta::where('venta_id', $venta1->id)->where('producto_venta_id', $this->quesoId)->firstOrFail();
        $this->assertSame(36.00, (float) $lineaQueso1->subtotal);
        $this->assertSame('UNITARIO', $lineaQueso1->tipo_precio->value);

        // Vender más de lo que hay: agregarLinea ya lo rechaza (no llega a entrar al carrito),
        // usando la MISMA fórmula que RegistrarVenta (CalcularLineasVenta) — ver cambio "Ventas,
        // productos sin stock".
        Livewire::test(VentaFormulario::class)
            ->set('productoParaAgregar', $this->quesoId)
            ->set('cantidadParaAgregar', '100')
            ->call('agregarLinea')
            ->assertHasErrors('cantidadParaAgregar')
            ->assertSee('Disponible: 7')
            ->assertSet('lineas', []);

        $this->assertSame(7, ProductoVenta::find($this->quesoId)->stock_propio); // no se descontó nada

        // ---------------------------------------------------------------
        // Paso 8 (Livewire): anular la Venta 1 desde el listado, con motivo obligatorio.
        // ---------------------------------------------------------------
        Livewire::test(VentasIndex::class)
            ->call('abrirModalAnular', $venta1->id)
            ->set('motivoAnulacion', '')
            ->call('confirmarAnular')
            ->assertHasErrors('motivoAnulacion');

        $this->assertFalse((bool) $venta1->refresh()->anulada);

        Livewire::test(VentasIndex::class)
            ->call('abrirModalAnular', $venta1->id)
            ->set('motivoAnulacion', 'El cliente devolvió el producto por un defecto de calidad.')
            ->call('confirmarAnular')
            ->assertHasNoErrors()
            ->assertSee('Venta anulada: el stock fue repuesto.');

        $this->assertTrue((bool) $venta1->refresh()->anulada);
        $this->assertSame(
            'El cliente devolvió el producto por un defecto de calidad.',
            $venta1->motivo_anulacion,
        );
        $this->assertSame(10, ProductoVenta::find($this->quesoId)->stock_propio); // 7 + 3 repuestos
        $this->assertSame(50, ProductoVenta::find($this->lecheFrescaId)->stock_propio); // 46 + 4 repuestos

        // Anular otra vez: rechazada, con el error visible en el modal.
        Livewire::test(VentasIndex::class)
            ->call('abrirModalAnular', $venta1->id)
            ->set('motivoAnulacion', 'Segundo intento')
            ->call('confirmarAnular')
            ->assertHasErrors('motivoAnulacion');

        $this->assertSame(10, ProductoVenta::find($this->quesoId)->stock_propio);
    }
}
