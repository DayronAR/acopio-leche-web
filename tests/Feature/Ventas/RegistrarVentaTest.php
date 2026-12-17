<?php

declare(strict_types=1);

namespace Tests\Feature\Ventas;

use App\Application\ProductosVenta\GuardarProductoVenta;
use App\Application\Recetas\GuardarReceta;
use App\Application\Ventas\RegistrarVenta;
use App\Domain\Enums\CategoriaProductoDerivado;
use App\Domain\Enums\EstadoProductoVenta;
use App\Domain\Enums\TipoAfectacionIgv;
use App\Domain\Enums\TipoDocumentoCliente;
use App\Domain\Enums\UnidadMedida;
use App\Domain\Exceptions\ProductoVentaNoConfiguradoException;
use App\Domain\Exceptions\VentaStockInsuficienteException;
use App\Domain\Repositories\ProductoVentaRepositorio;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\LineaVenta;
use App\Infrastructure\Persistence\Eloquent\ProductoVenta;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Infrastructure\Persistence\Eloquent\Venta as VentaEloquent;
use Database\Seeders\SeriesComprobanteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * EXTENSIÓN PROPUESTA (Fase 3, pendiente de validar con el interesado): RegistrarVenta —
 * descuenta stock de ambos orígenes, bloquea sin tocar nada si algo no alcanza, y respeta las
 * reglas de cliente de App\Domain\Venta a través de todo el flujo real (no solo en aislado).
 */
class RegistrarVentaTest extends TestCase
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

    public function test_vende_leche_fresca_descuenta_el_stock_propio_y_registra_la_venta(): void
    {
        ['productoId' => $productoId] = $this->configurarLecheFresca(100.0);
        $usuario = Usuario::factory()->create();

        $venta = app(RegistrarVenta::class)->ejecutar(
            tipoDocumentoCliente: null,
            numeroDocumentoCliente: null,
            nombreCliente: null,
            direccionCliente: null,
            lineas: [['productoVentaId' => $productoId, 'cantidad' => 15]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );

        // 15 >= cantidadMinimaMayorista (10): se aplica el precio mayorista 2.5 -> 15 x 2.5 = 37.5
        $this->assertSame(37.5, $venta->total);
        $this->assertSame(85, ProductoVenta::find($productoId)->stock_propio);
        $this->assertNotNull(VentaEloquent::find($venta->id));
        $this->assertSame(1, LineaVenta::where('venta_id', $venta->id)->count());
    }

    public function test_vende_queso_descuenta_el_stock_propio_y_registra_la_venta(): void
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

        // 12 >= cantidadMinimaMayorista (5): se aplica el precio mayorista 8.0 -> 12 x 8.0 = 96.0
        $this->assertSame(96.0, $venta->total);
        $this->assertSame(18, ProductoVenta::find($productoId)->stock_propio);
    }

    public function test_venta_con_varias_lineas_acumula_el_total_con_bcmath(): void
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
                ['productoVentaId' => $lecheId, 'cantidad' => 3],
                ['productoVentaId' => $quesoId, 'cantidad' => 2],
            ],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );

        // 3 x 3.0 (unitario leche) + 2 x 10.0 (unitario queso, bajo el mínimo mayorista de 5) = 29.0
        $this->assertSame(29.0, $venta->total);
    }

    public function test_bloquea_venta_si_falta_stock_de_leche_fresca_y_no_descuenta_nada(): void
    {
        ['productoId' => $productoId] = $this->configurarLecheFresca(8.0);
        $usuario = Usuario::factory()->create();

        try {
            app(RegistrarVenta::class)->ejecutar(
                tipoDocumentoCliente: null,
                numeroDocumentoCliente: null,
                nombreCliente: null,
                direccionCliente: null,
                lineas: [['productoVentaId' => $productoId, 'cantidad' => 10]],
                fecha: now()->toImmutable(),
                usuarioId: $usuario->id,
            );
            $this->fail('Se esperaba VentaStockInsuficienteException.');
        } catch (VentaStockInsuficienteException $e) {
            $this->assertSame(10, $e->faltantes[0]->cantidadNecesaria);
            $this->assertSame(8, $e->faltantes[0]->cantidadDisponible);
        }

        $this->assertSame(8, ProductoVenta::find($productoId)->stock_propio);
        $this->assertSame(0, VentaEloquent::count());
    }

    public function test_bloquea_venta_si_falta_stock_de_queso_y_no_descuenta_nada(): void
    {
        $productoId = $this->configurarQuesoConStock(5);
        $usuario = Usuario::factory()->create();

        try {
            app(RegistrarVenta::class)->ejecutar(
                tipoDocumentoCliente: null,
                numeroDocumentoCliente: null,
                nombreCliente: null,
                direccionCliente: null,
                lineas: [['productoVentaId' => $productoId, 'cantidad' => 10]],
                fecha: now()->toImmutable(),
                usuarioId: $usuario->id,
            );
            $this->fail('Se esperaba VentaStockInsuficienteException.');
        } catch (VentaStockInsuficienteException $e) {
            $this->assertSame(10, $e->faltantes[0]->cantidadNecesaria);
            $this->assertSame(5, $e->faltantes[0]->cantidadDisponible);
        }

        $this->assertSame(5, ProductoVenta::find($productoId)->stock_propio);
        $this->assertSame(0, VentaEloquent::count());
    }

    /**
     * BUG encontrado durante el test de flujo completo (tests/Feature/FlujoVentaQuesoTest):
     * CalcularLineasVenta evaluaba cada línea por separado, así que dos líneas del MISMO
     * producto (1 y 2, contra un stock de 2) "alcanzaban" cada una por su cuenta (1≤2 y 2≤2) y el
     * bloqueo previo nunca disparaba — el error real aparecía recién dentro de la transacción,
     * con StockProductoInsuficienteException (no VentaStockInsuficienteException) y un detalle
     * equivocado ("se pidieron 2, hay 1", la vista parcial tras descontar la primera línea).
     * Corregido sumando cantidades por productoVentaId antes de comparar contra el stock.
     */
    public function test_dos_lineas_del_mismo_producto_suman_cantidades_antes_de_bloquear(): void
    {
        $productoId = $this->configurarQuesoConStock(2);
        $usuario = Usuario::factory()->create();

        try {
            app(RegistrarVenta::class)->ejecutar(
                tipoDocumentoCliente: null,
                numeroDocumentoCliente: null,
                nombreCliente: null,
                direccionCliente: null,
                lineas: [
                    ['productoVentaId' => $productoId, 'cantidad' => 1],
                    ['productoVentaId' => $productoId, 'cantidad' => 2],
                ],
                fecha: now()->toImmutable(),
                usuarioId: $usuario->id,
            );
            $this->fail('Se esperaba VentaStockInsuficienteException.');
        } catch (VentaStockInsuficienteException $e) {
            $this->assertCount(1, $e->faltantes);
            $this->assertSame(3, $e->faltantes[0]->cantidadNecesaria);
            $this->assertSame(2, $e->faltantes[0]->cantidadDisponible);
        }

        $this->assertSame(2, ProductoVenta::find($productoId)->stock_propio);
        $this->assertSame(0, VentaEloquent::count());
    }

    public function test_si_una_de_varias_lineas_no_alcanza_no_descuenta_ninguna(): void
    {
        ['productoId' => $lecheId] = $this->configurarLecheFresca(100.0);
        $quesoId = $this->configurarQuesoConStock(2); // no alcanza para 10
        $usuario = Usuario::factory()->create();

        try {
            app(RegistrarVenta::class)->ejecutar(
                tipoDocumentoCliente: null,
                numeroDocumentoCliente: null,
                nombreCliente: null,
                direccionCliente: null,
                lineas: [
                    ['productoVentaId' => $lecheId, 'cantidad' => 5],
                    ['productoVentaId' => $quesoId, 'cantidad' => 10],
                ],
                fecha: now()->toImmutable(),
                usuarioId: $usuario->id,
            );
            $this->fail('Se esperaba VentaStockInsuficienteException.');
        } catch (VentaStockInsuficienteException $e) {
            $this->assertCount(1, $e->faltantes);
        }

        // La línea de leche (que sí alcanzaba) tampoco debió descontarse: todo o nada.
        $this->assertSame(100, ProductoVenta::find($lecheId)->stock_propio);
        $this->assertSame(2, ProductoVenta::find($quesoId)->stock_propio);
        $this->assertSame(0, VentaEloquent::count());
    }

    public function test_rechaza_vender_un_producto_pendiente_de_configuracion(): void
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

        app(ProductoVentaRepositorio::class)->guardar(new \App\Domain\ProductoVenta(
            id: $productoId = (string) Str::uuid(),
            nombre: $receta->nombreProducto,
            unidadMedida: UnidadMedida::UNIDAD,
            estado: EstadoProductoVenta::PENDIENTE_CONFIGURACION,
            recetaId: $receta->id,
            stockPropio: 0,
            precioUnitario: null,
            precioMayorista: null,
            cantidadMinimaMayorista: null,
            tipoAfectacionIgv: null,
        ));

        $usuario = Usuario::factory()->create();

        $this->expectException(ProductoVentaNoConfiguradoException::class);

        app(RegistrarVenta::class)->ejecutar(
            tipoDocumentoCliente: null,
            numeroDocumentoCliente: null,
            nombreCliente: null,
            direccionCliente: null,
            lineas: [['productoVentaId' => $productoId, 'cantidad' => 1]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );
    }

    public function test_rechaza_venta_a_cliente_varios_sobre_el_umbral(): void
    {
        ['productoId' => $productoId] = $this->configurarLecheFresca(1000.0);
        $usuario = Usuario::factory()->create();

        // 300 >= cantidadMinimaMayorista (10): precio mayorista 2.5 -> 300 x 2.5 = 750.0, sobre el umbral de 700.0
        $this->expectException(\InvalidArgumentException::class);

        app(RegistrarVenta::class)->ejecutar(
            tipoDocumentoCliente: null,
            numeroDocumentoCliente: null,
            nombreCliente: null,
            direccionCliente: null,
            lineas: [['productoVentaId' => $productoId, 'cantidad' => 300]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );
    }

    public function test_permite_venta_a_cliente_varios_bajo_el_umbral(): void
    {
        ['productoId' => $productoId] = $this->configurarLecheFresca(1000.0);
        $usuario = Usuario::factory()->create();

        // 200 x 2.5 (precio mayorista) = 500.0, bajo el umbral de 700.0
        $venta = app(RegistrarVenta::class)->ejecutar(
            tipoDocumentoCliente: null,
            numeroDocumentoCliente: null,
            nombreCliente: null,
            direccionCliente: null,
            lineas: [['productoVentaId' => $productoId, 'cantidad' => 200]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );

        $this->assertSame(500.0, $venta->total);
    }

    public function test_permite_venta_sobre_el_umbral_con_cliente_identificado(): void
    {
        ['productoId' => $productoId] = $this->configurarLecheFresca(1000.0);
        $usuario = Usuario::factory()->create();

        $venta = app(RegistrarVenta::class)->ejecutar(
            tipoDocumentoCliente: TipoDocumentoCliente::RUC,
            numeroDocumentoCliente: '12345678901',
            nombreCliente: 'Distribuidora SAC',
            direccionCliente: null,
            lineas: [['productoVentaId' => $productoId, 'cantidad' => 300]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );

        $this->assertSame(750.0, $venta->total);
        $this->assertSame('12345678901', VentaEloquent::find($venta->id)->numero_documento_cliente);
    }
}
