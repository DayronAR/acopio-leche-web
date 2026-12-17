<?php

declare(strict_types=1);

namespace Tests\Feature\ProductosVenta;

use App\Application\ProductosVenta\GuardarProductoVenta;
use App\Application\ProductosVenta\RegistrarSalidaPorVenta;
use App\Application\Recetas\GuardarReceta;
use App\Domain\Enums\CategoriaProductoDerivado;
use App\Domain\Enums\EstadoProductoVenta;
use App\Domain\Enums\TipoAfectacionIgv;
use App\Domain\Enums\UnidadMedida;
use App\Domain\Exceptions\ProductoVentaNoConfiguradoException;
use App\Domain\Exceptions\StockProductoInsuficienteException;
use App\Domain\Repositories\ProductoVentaRepositorio;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\MovimientoProductoVenta;
use App\Infrastructure\Persistence\Eloquent\ProductoVenta;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Infrastructure\Persistence\Eloquent\Venta as VentaEloquent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class RegistrarSalidaPorVentaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * RegistrarSalidaPorVenta exige un venta_id real (FK a `ventas`): estos tests prueban el
     * "motor" de stock en aislado, sin pasar por RegistrarVenta, así que arman una venta mínima
     * a mano (sin líneas ni cliente — no le interesa a estos tests, solo su id).
     */
    private function ventaDummyId(): string
    {
        static $correlativo = 0;
        $correlativo++;

        $venta = new VentaEloquent;
        $venta->id = (string) Str::uuid();
        $venta->fecha = now();
        $venta->total = 1.0;
        $venta->anulada = false;
        $venta->usuario_id = Usuario::factory()->create()->id;
        $venta->tipo_comprobante = 'BOLETA';
        $venta->serie = 'B001';
        $venta->correlativo = $correlativo;
        $venta->save();

        return $venta->id;
    }

    /** "Leche fresca" ya no es un origen=INSUMO especial: es una receta más (1 insumo, cantidad 1:1). */
    private function configurarLecheFrescaConStock(int $stockInicial): string
    {
        $insumo = InsumoLacteo::factory()->create(['nombre_insumo' => 'Leche cruda']);

        $receta = app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: 'Leche fresca',
            categoria: CategoriaProductoDerivado::OTRO,
            tiempoPreparacionMinutos: 0,
            tiempoProcesoMinutos: 0,
            temperaturaConservacion: 'Refrigerada',
            ingredientes: [['insumoId' => $insumo->id, 'cantidad' => 1.0]],
        );

        $producto = app(GuardarProductoVenta::class)->ejecutar(
            recetaId: $receta->id,
            precioUnitario: 3.0,
            precioMayorista: 2.5,
            cantidadMinimaMayorista: 10,
            tipoAfectacionIgv: TipoAfectacionIgv::EXONERADO,
        );

        app(ProductoVentaRepositorio::class)->guardar(
            app(ProductoVentaRepositorio::class)->buscarPorId($producto->id)->conStockPropio($stockInicial),
        );

        return $producto->id;
    }

    private function configurarQuesoConStock(int $stockInicial): string
    {
        $insumo = InsumoLacteo::factory()->create(['cantidad_disponible' => 1000.0]);

        $recetaId = app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: 'Queso fresco',
            categoria: CategoriaProductoDerivado::QUESO,
            tiempoPreparacionMinutos: 30,
            tiempoProcesoMinutos: 60,
            temperaturaConservacion: '2-6 °C',
            ingredientes: [['insumoId' => $insumo->id, 'cantidad' => 1.0]],
        )->id;

        $producto = app(GuardarProductoVenta::class)->ejecutar(
            recetaId: $recetaId,
            precioUnitario: 10.0,
            precioMayorista: 8.0,
            cantidadMinimaMayorista: 5,
            tipoAfectacionIgv: TipoAfectacionIgv::GRAVADO,
        );

        app(ProductoVentaRepositorio::class)->guardar(
            app(ProductoVentaRepositorio::class)->buscarPorId($producto->id)->conStockPropio($stockInicial),
        );

        return $producto->id;
    }

    public function test_vender_un_producto_pendiente_lanza_excepcion(): void
    {
        $insumo = InsumoLacteo::factory()->create();
        $receta = app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: 'Receta sin precio',
            categoria: CategoriaProductoDerivado::OTRO,
            tiempoPreparacionMinutos: 0,
            tiempoProcesoMinutos: 0,
            temperaturaConservacion: 'Ambiente',
            ingredientes: [['insumoId' => $insumo->id, 'cantidad' => 1.0]],
        );

        $producto = new \App\Domain\ProductoVenta(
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

        $this->expectException(ProductoVentaNoConfiguradoException::class);

        app(RegistrarSalidaPorVenta::class)->ejecutar($producto->id, 1, now()->toImmutable(), $this->ventaDummyId());
    }

    public function test_vende_leche_fresca_descuenta_el_stock_propio_y_deja_movimiento_de_venta(): void
    {
        $productoId = $this->configurarLecheFrescaConStock(100);

        app(RegistrarSalidaPorVenta::class)->ejecutar($productoId, 15, now()->toImmutable(), $this->ventaDummyId());

        $this->assertSame(85, ProductoVenta::find($productoId)->stock_propio);

        $movimiento = MovimientoProductoVenta::where('producto_venta_id', $productoId)->where('tipo', 'VENTA')->first();
        $this->assertNotNull($movimiento, 'Se esperaba un movimiento de tipo VENTA en el log del producto.');
        $this->assertSame(15, $movimiento->cantidad);
    }

    public function test_vende_queso_descuenta_el_stock_propio(): void
    {
        $productoId = $this->configurarQuesoConStock(30);

        app(RegistrarSalidaPorVenta::class)->ejecutar($productoId, 12, now()->toImmutable(), $this->ventaDummyId());

        $this->assertSame(18, ProductoVenta::find($productoId)->stock_propio);
    }

    public function test_rechaza_vender_mas_queso_que_el_stock_propio(): void
    {
        $productoId = $this->configurarQuesoConStock(5);

        try {
            app(RegistrarSalidaPorVenta::class)->ejecutar($productoId, 10, now()->toImmutable(), $this->ventaDummyId());
            $this->fail('Se esperaba StockProductoInsuficienteException.');
        } catch (StockProductoInsuficienteException $e) {
            $this->assertSame(10, $e->cantidadNecesaria);
            $this->assertSame(5, $e->cantidadDisponible);
        }

        $this->assertSame(5, ProductoVenta::find($productoId)->stock_propio);
    }
}
