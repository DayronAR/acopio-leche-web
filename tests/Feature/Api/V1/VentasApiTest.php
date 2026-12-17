<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Application\ProductosVenta\GuardarProductoVenta;
use App\Application\Recetas\GuardarReceta;
use App\Domain\Enums\CategoriaProductoDerivado;
use App\Domain\Enums\TipoAfectacionIgv;
use App\Domain\Repositories\ProductoVentaRepositorio;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\ProductoVenta;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Infrastructure\Persistence\Eloquent\Venta;
use Database\Seeders\SeriesComprobanteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Cubre el contrato de docs/api-contrato.md, Fase 8: /api/v1/ventas. Solo ADMINISTRADOR; registra
 * y anula con los mismos casos de uso que la web (stock, precio mayorista, comprobante) y el
 * registro es idempotente por id.
 */
class VentasApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SeriesComprobanteSeeder::class);
    }

    /** Queso: unitario 10.00, mayorista 8.00 desde 5 unidades. */
    private function crearQueso(int $stock): string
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

        $repositorio = app(ProductoVentaRepositorio::class);
        $repositorio->guardar($repositorio->buscarPorId($producto->id)->conStockPropio($stock));

        return $producto->id;
    }

    private function comoAdministrador(): Usuario
    {
        $admin = Usuario::factory()->create();
        Sanctum::actingAs($admin);

        return $admin;
    }

    public function test_otro_rol_no_tiene_acceso(): void
    {
        Sanctum::actingAs(Usuario::factory()->acopiador()->create());

        $this->getJson('/api/v1/ventas/productos')->assertForbidden();
        $this->putJson('/api/v1/ventas/'.Str::uuid(), [])->assertForbidden();
    }

    public function test_sin_token_responde_401(): void
    {
        $this->getJson('/api/v1/ventas')->assertUnauthorized();
    }

    public function test_lista_los_productos_con_stock_y_precios(): void
    {
        $this->comoAdministrador();
        $id = $this->crearQueso(30);

        $this->getJson('/api/v1/ventas/productos')
            ->assertOk()
            ->assertJsonPath('umbral_cliente_varios', '700.00')
            ->assertJsonPath('productos.0.id', $id)
            ->assertJsonPath('productos.0.vendible', true)
            ->assertJsonPath('productos.0.stock', 30)
            ->assertJsonPath('productos.0.precio_unitario', '10.00')
            ->assertJsonPath('productos.0.precio_mayorista', '8.00')
            ->assertJsonPath('productos.0.cantidad_minima_mayorista', 5);
    }

    public function test_registra_venta_a_cliente_varios_con_precio_mayorista_y_descuenta_stock(): void
    {
        $admin = $this->comoAdministrador();
        $productoId = $this->crearQueso(30);
        $ventaId = (string) Str::uuid();

        $this->putJson("/api/v1/ventas/{$ventaId}", [
            'lineas' => [['producto_venta_id' => $productoId, 'cantidad' => 6]],
        ])
            ->assertOk()
            ->assertJsonPath('aplicado', true)
            ->assertJsonPath('venta.id', $ventaId)
            ->assertJsonPath('venta.total', '48.00')
            ->assertJsonPath('venta.tipo_comprobante', 'BOLETA')
            ->assertJsonPath('venta.lineas.0.tipo_precio', 'MAYORISTA')
            ->assertJsonPath('venta.lineas.0.nombre_producto', 'Queso fresco')
            ->assertJsonPath('venta.registrada_por', $admin->nombre_completo);

        $this->assertSame(24, ProductoVenta::find($productoId)->stock_propio);
    }

    public function test_reenviar_la_misma_venta_no_la_registra_dos_veces(): void
    {
        $this->comoAdministrador();
        $productoId = $this->crearQueso(30);
        $ventaId = (string) Str::uuid();
        $cuerpo = ['lineas' => [['producto_venta_id' => $productoId, 'cantidad' => 2]]];

        $this->putJson("/api/v1/ventas/{$ventaId}", $cuerpo)->assertOk();
        $this->putJson("/api/v1/ventas/{$ventaId}", $cuerpo)
            ->assertOk()
            ->assertJsonPath('aplicado', false)
            ->assertJsonPath('venta.total', '20.00');

        $this->assertSame(1, Venta::count());
        $this->assertSame(28, ProductoVenta::find($productoId)->stock_propio);
    }

    public function test_sin_stock_suficiente_responde_422_y_no_registra_nada(): void
    {
        $this->comoAdministrador();
        $productoId = $this->crearQueso(3);

        $this->putJson('/api/v1/ventas/'.Str::uuid(), [
            'lineas' => [['producto_venta_id' => $productoId, 'cantidad' => 5]],
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.lineas.0', 'Queso fresco: pides 5 y hay 3.');

        $this->assertSame(0, Venta::count());
        $this->assertSame(3, ProductoVenta::find($productoId)->stock_propio);
    }

    public function test_con_ruc_emite_factura_y_valida_el_largo_del_documento(): void
    {
        $this->comoAdministrador();
        $productoId = $this->crearQueso(30);
        $lineas = [['producto_venta_id' => $productoId, 'cantidad' => 1]];

        $this->putJson('/api/v1/ventas/'.Str::uuid(), [
            'tipo_documento_cliente' => 'RUC',
            'numero_documento_cliente' => '123',
            'nombre_cliente' => 'Bodega Central SAC',
            'lineas' => $lineas,
        ])->assertUnprocessable()->assertJsonValidationErrors('cliente');

        $this->putJson('/api/v1/ventas/'.Str::uuid(), [
            'tipo_documento_cliente' => 'RUC',
            'numero_documento_cliente' => '20123456789',
            'nombre_cliente' => 'Bodega Central SAC',
            'lineas' => $lineas,
        ])
            ->assertOk()
            ->assertJsonPath('venta.tipo_comprobante', 'FACTURA')
            ->assertJsonPath('venta.nombre_cliente', 'Bodega Central SAC');

        // El intento rechazado no descontó stock ni consumió una venta.
        $this->assertSame(1, Venta::count());
        $this->assertSame(29, ProductoVenta::find($productoId)->stock_propio);
    }

    public function test_cliente_varios_no_acepta_datos_de_cliente(): void
    {
        $this->comoAdministrador();
        $productoId = $this->crearQueso(30);

        $this->putJson('/api/v1/ventas/'.Str::uuid(), [
            'nombre_cliente' => 'Alguien',
            'lineas' => [['producto_venta_id' => $productoId, 'cantidad' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors('nombre_cliente');
    }

    public function test_lista_las_ventas_y_anula_reponiendo_el_stock(): void
    {
        $this->comoAdministrador();
        $productoId = $this->crearQueso(30);
        $ventaId = (string) Str::uuid();
        $this->putJson("/api/v1/ventas/{$ventaId}", [
            'lineas' => [['producto_venta_id' => $productoId, 'cantidad' => 4]],
        ])->assertOk();

        $this->getJson('/api/v1/ventas')
            ->assertOk()
            ->assertJsonCount(1, 'ventas')
            ->assertJsonPath('ventas.0.id', $ventaId)
            ->assertJsonPath('ventas.0.anulada', false);

        $this->postJson("/api/v1/ventas/{$ventaId}/anular", [])->assertUnprocessable()->assertJsonValidationErrors('motivo');

        $this->postJson("/api/v1/ventas/{$ventaId}/anular", ['motivo' => 'Cliente devolvió el producto'])
            ->assertOk()
            ->assertJsonPath('venta.anulada', true)
            ->assertJsonPath('venta.motivo_anulacion', 'Cliente devolvió el producto');

        $this->assertSame(30, ProductoVenta::find($productoId)->stock_propio);

        $this->postJson("/api/v1/ventas/{$ventaId}/anular", ['motivo' => 'Otra vez'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('venta');
    }
}
