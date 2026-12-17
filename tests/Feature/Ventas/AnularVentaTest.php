<?php

declare(strict_types=1);

namespace Tests\Feature\Ventas;

use App\Application\ProductosVenta\GuardarProductoVenta;
use App\Application\Recetas\GuardarReceta;
use App\Application\Ventas\AnularVenta;
use App\Application\Ventas\RegistrarVenta;
use App\Domain\Enums\CategoriaProductoDerivado;
use App\Domain\Enums\TipoAfectacionIgv;
use App\Domain\Exceptions\RegistroNoEncontradoException;
use App\Domain\Exceptions\VentaYaAnuladaException;
use App\Domain\Repositories\ProductoVentaRepositorio;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\MovimientoProductoVenta;
use App\Infrastructure\Persistence\Eloquent\ProductoVenta;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Infrastructure\Persistence\Eloquent\Venta as VentaEloquent;
use Database\Seeders\SeriesComprobanteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * AnularVenta — repone el stock propio de cada línea, deja un movimiento de reversión (nunca
 * borra ni toca el movimiento de VENTA original) y exige un motivo no vacío (ver App\Domain\Venta).
 */
class AnularVentaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SeriesComprobanteSeeder::class);
    }

    /** "Leche fresca" ya no es un origen=INSUMO especial: es una receta más (1 insumo, cantidad 1:1), igual que Queso. */
    private function configurarLecheFresca(float $stockInicial = 100.0): array
    {
        $insumo = InsumoLacteo::factory()->create();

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
            app(ProductoVentaRepositorio::class)->buscarPorId($producto->id)->conStockPropio((int) $stockInicial),
        );

        return ['productoId' => $producto->id, 'insumoId' => $insumo->id];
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

    public function test_anular_venta_de_leche_fresca_repone_el_stock_propio_y_registra_reversion(): void
    {
        ['productoId' => $productoId] = $this->configurarLecheFresca(100.0);
        $usuario = Usuario::factory()->create();

        $venta = app(RegistrarVenta::class)->ejecutar(
            tipoDocumentoCliente: null,
            numeroDocumentoCliente: null,
            nombreCliente: null,
            direccionCliente: null,
            lineas: [['productoVentaId' => $productoId, 'cantidad' => 3]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );

        $this->assertSame(97, ProductoVenta::find($productoId)->stock_propio);

        app(AnularVenta::class)->ejecutar($venta->id, 'El cliente devolvió el producto', $usuario->id, now()->toImmutable());

        $this->assertSame(100, ProductoVenta::find($productoId)->stock_propio);
        $this->assertTrue((bool) VentaEloquent::find($venta->id)->anulada);
        $this->assertSame('El cliente devolvió el producto', VentaEloquent::find($venta->id)->motivo_anulacion);

        $reversion = MovimientoProductoVenta::where('producto_venta_id', $productoId)->where('tipo', 'REVERSION_VENTA')->first();
        $this->assertNotNull($reversion, 'Se esperaba un movimiento de tipo REVERSION_VENTA en el log del producto.');
        $this->assertSame(3, $reversion->cantidad);
        $this->assertSame($venta->id, $reversion->venta_id);

        // El movimiento de VENTA original queda intacto, nunca se borra ni se modifica.
        $this->assertNotNull(MovimientoProductoVenta::where('producto_venta_id', $productoId)->where('tipo', 'VENTA')->first());
    }

    public function test_anular_venta_de_queso_repone_el_stock_propio_y_registra_reversion(): void
    {
        $productoId = $this->configurarQuesoConStock(30);
        $usuario = Usuario::factory()->create();

        $venta = app(RegistrarVenta::class)->ejecutar(
            tipoDocumentoCliente: null,
            numeroDocumentoCliente: null,
            nombreCliente: null,
            direccionCliente: null,
            lineas: [['productoVentaId' => $productoId, 'cantidad' => 12]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );

        $this->assertSame(18, ProductoVenta::find($productoId)->stock_propio);

        app(AnularVenta::class)->ejecutar($venta->id, 'Error al registrar la venta', $usuario->id, now()->toImmutable());

        $this->assertSame(30, ProductoVenta::find($productoId)->stock_propio);
        $this->assertTrue((bool) VentaEloquent::find($venta->id)->anulada);

        $reversion = MovimientoProductoVenta::where('producto_venta_id', $productoId)->where('tipo', 'REVERSION_VENTA')->first();
        $this->assertNotNull($reversion, 'Se esperaba un movimiento de tipo REVERSION_VENTA en el log del producto.');
        $this->assertSame(12, $reversion->cantidad);
        $this->assertSame($venta->id, $reversion->venta_id);

        $this->assertNotNull(MovimientoProductoVenta::where('producto_venta_id', $productoId)->where('tipo', 'VENTA')->first());
    }

    public function test_anular_venta_con_varias_lineas_repone_todas(): void
    {
        ['productoId' => $lecheId] = $this->configurarLecheFresca(100.0);
        $quesoId = $this->configurarQuesoConStock(30);
        $usuario = Usuario::factory()->create();

        $venta = app(RegistrarVenta::class)->ejecutar(
            tipoDocumentoCliente: null,
            numeroDocumentoCliente: null,
            nombreCliente: null,
            direccionCliente: null,
            lineas: [
                ['productoVentaId' => $lecheId, 'cantidad' => 5],
                ['productoVentaId' => $quesoId, 'cantidad' => 4],
            ],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );

        app(AnularVenta::class)->ejecutar($venta->id, 'Cliente canceló el pedido', $usuario->id, now()->toImmutable());

        $this->assertSame(100, ProductoVenta::find($lecheId)->stock_propio);
        $this->assertSame(30, ProductoVenta::find($quesoId)->stock_propio);
    }

    public function test_rechaza_anular_una_venta_ya_anulada(): void
    {
        ['productoId' => $productoId] = $this->configurarLecheFresca(100.0);
        $usuario = Usuario::factory()->create();

        $venta = app(RegistrarVenta::class)->ejecutar(
            tipoDocumentoCliente: null,
            numeroDocumentoCliente: null,
            nombreCliente: null,
            direccionCliente: null,
            lineas: [['productoVentaId' => $productoId, 'cantidad' => 3]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );

        app(AnularVenta::class)->ejecutar($venta->id, 'Motivo original', $usuario->id, now()->toImmutable());

        $this->expectException(VentaYaAnuladaException::class);

        app(AnularVenta::class)->ejecutar($venta->id, 'Segundo intento', $usuario->id, now()->toImmutable());
    }

    public function test_rechaza_anular_con_motivo_vacio(): void
    {
        ['productoId' => $productoId] = $this->configurarLecheFresca(100.0);
        $usuario = Usuario::factory()->create();

        $venta = app(RegistrarVenta::class)->ejecutar(
            tipoDocumentoCliente: null,
            numeroDocumentoCliente: null,
            nombreCliente: null,
            direccionCliente: null,
            lineas: [['productoVentaId' => $productoId, 'cantidad' => 3]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );

        $this->expectException(\InvalidArgumentException::class);

        app(AnularVenta::class)->ejecutar($venta->id, '   ', $usuario->id, now()->toImmutable());
    }

    public function test_anular_venta_inexistente_lanza_excepcion(): void
    {
        $usuario = Usuario::factory()->create();

        $this->expectException(RegistroNoEncontradoException::class);

        app(AnularVenta::class)->ejecutar('id-que-no-existe', 'Motivo', $usuario->id, now()->toImmutable());
    }
}
