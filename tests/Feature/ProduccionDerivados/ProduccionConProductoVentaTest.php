<?php

declare(strict_types=1);

namespace Tests\Feature\ProduccionDerivados;

use App\Application\ProduccionDerivados\AnularProduccionDerivado;
use App\Application\ProduccionDerivados\RegistrarProduccionDerivado;
use App\Application\ProductosVenta\GuardarProductoVenta;
use App\Application\ProductosVenta\RegistrarSalidaPorVenta;
use App\Application\Recetas\GuardarReceta;
use App\Domain\Enums\CategoriaProductoDerivado;
use App\Domain\Enums\TipoAfectacionIgv;
use App\Domain\Exceptions\StockProductoInsuficienteParaAnularException;
use App\Infrastructure\Persistence\Eloquent\DetalleProduccionDerivado;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\ProductoVenta;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Infrastructure\Persistence\Eloquent\Venta as VentaEloquent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Integración entre RegistrarProduccionDerivado/AnularProduccionDerivado y el ProductoVenta
 * vinculado a la receta producida.
 */
class ProduccionConProductoVentaTest extends TestCase
{
    use RefreshDatabase;

    private function crearRecetaConIngrediente(): string
    {
        $insumo = InsumoLacteo::factory()->create(['cantidad_disponible' => 1000.0]);

        return app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: 'Queso fresco',
            categoria: CategoriaProductoDerivado::QUESO,
            tiempoPreparacionMinutos: 30,
            tiempoProcesoMinutos: 60,
            temperaturaConservacion: '2-6 °C',
            ingredientes: [['insumoId' => $insumo->id, 'cantidad' => 1.0]],
        )->id;
    }

    private function vincularQueso(string $recetaId): string
    {
        $producto = app(GuardarProductoVenta::class)->ejecutar(
            recetaId: $recetaId,
            precioUnitario: 10.0,
            precioMayorista: 8.0,
            cantidadMinimaMayorista: 5,
            tipoAfectacionIgv: TipoAfectacionIgv::GRAVADO,
        );

        return $producto->id;
    }

    /** RegistrarSalidaPorVenta exige un venta_id real (FK a `ventas`) — venta mínima solo para eso. */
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

    public function test_registrar_produccion_de_receta_vinculada_suma_stock_al_producto(): void
    {
        $recetaId = $this->crearRecetaConIngrediente();
        $productoId = $this->vincularQueso($recetaId);
        $usuario = Usuario::factory()->create();

        app(RegistrarProduccionDerivado::class)->ejecutar(
            lineas: [['recetaId' => $recetaId, 'cantidadUnidades' => 10]],
            codigoLote: 'LOTE-001',
            fechaProduccion: now()->toImmutable(),
            responsableId: $usuario->id,
            observaciones: null,
        );

        $this->assertSame(10, ProductoVenta::find($productoId)->stock_propio);
    }

    public function test_registrar_produccion_de_receta_sin_producto_vinculado_no_falla(): void
    {
        $recetaId = $this->crearRecetaConIngrediente();
        $usuario = Usuario::factory()->create();

        $produccion = app(RegistrarProduccionDerivado::class)->ejecutar(
            lineas: [['recetaId' => $recetaId, 'cantidadUnidades' => 10]],
            codigoLote: 'LOTE-002',
            fechaProduccion: now()->toImmutable(),
            responsableId: $usuario->id,
            observaciones: null,
        );

        $this->assertSame(10, $produccion->detalle[0]->cantidadUnidadesProducidas);
        $this->assertSame(0, ProductoVenta::count());
    }

    public function test_anular_bloqueada_si_ya_se_vendio_parte_del_stock_que_aporto(): void
    {
        $recetaId = $this->crearRecetaConIngrediente();
        $productoId = $this->vincularQueso($recetaId);
        $usuario = Usuario::factory()->create();

        $produccion = app(RegistrarProduccionDerivado::class)->ejecutar(
            lineas: [['recetaId' => $recetaId, 'cantidadUnidades' => 10]],
            codigoLote: 'LOTE-A',
            fechaProduccion: now()->toImmutable(),
            responsableId: $usuario->id,
            observaciones: null,
        );
        $detalleId = $produccion->detalle[0]->id;

        app(RegistrarSalidaPorVenta::class)->ejecutar($productoId, 3, now()->toImmutable(), $this->ventaDummyId());

        try {
            app(AnularProduccionDerivado::class)->ejecutar($produccion->id, $detalleId, now()->toImmutable());
            $this->fail('Se esperaba StockProductoInsuficienteParaAnularException.');
        } catch (StockProductoInsuficienteParaAnularException $e) {
            $this->assertSame(10, $e->cantidadAportada);
            $this->assertSame(7, $e->stockDisponible);
            $this->assertStringContainsString('3', $e->getMessage());
        }

        $this->assertFalse((bool) DetalleProduccionDerivado::find($detalleId)->anulada);
        $this->assertSame(7, ProductoVenta::find($productoId)->stock_propio);
    }

    public function test_anular_permitida_si_el_stock_de_otra_produccion_alcanza(): void
    {
        $recetaId = $this->crearRecetaConIngrediente();
        $productoId = $this->vincularQueso($recetaId);
        $usuario = Usuario::factory()->create();

        $produccionA = app(RegistrarProduccionDerivado::class)->ejecutar(
            lineas: [['recetaId' => $recetaId, 'cantidadUnidades' => 10]],
            codigoLote: 'LOTE-A',
            fechaProduccion: now()->toImmutable(),
            responsableId: $usuario->id,
            observaciones: null,
        );
        $detalleAId = $produccionA->detalle[0]->id;

        app(RegistrarSalidaPorVenta::class)->ejecutar($productoId, 3, now()->toImmutable(), $this->ventaDummyId());

        app(RegistrarProduccionDerivado::class)->ejecutar(
            lineas: [['recetaId' => $recetaId, 'cantidadUnidades' => 20]],
            codigoLote: 'LOTE-B',
            fechaProduccion: now()->toImmutable(),
            responsableId: $usuario->id,
            observaciones: null,
        );

        // Stock antes de anular A: 10 - 3 (venta) + 20 (lote B) = 27, alcanza para los 10 de A.
        $this->assertSame(27, ProductoVenta::find($productoId)->stock_propio);

        app(AnularProduccionDerivado::class)->ejecutar($produccionA->id, $detalleAId, now()->toImmutable());

        $this->assertTrue((bool) DetalleProduccionDerivado::find($detalleAId)->anulada);
        $this->assertSame(17, ProductoVenta::find($productoId)->stock_propio);
    }

    public function test_anular_una_produccion_de_receta_sin_producto_vinculado_funciona_normal(): void
    {
        $recetaId = $this->crearRecetaConIngrediente();
        $usuario = Usuario::factory()->create();

        $produccion = app(RegistrarProduccionDerivado::class)->ejecutar(
            lineas: [['recetaId' => $recetaId, 'cantidadUnidades' => 10]],
            codigoLote: 'LOTE-003',
            fechaProduccion: now()->toImmutable(),
            responsableId: $usuario->id,
            observaciones: null,
        );
        $detalleId = $produccion->detalle[0]->id;

        app(AnularProduccionDerivado::class)->ejecutar($produccion->id, $detalleId, now()->toImmutable());

        $this->assertTrue((bool) DetalleProduccionDerivado::find($detalleId)->anulada);
    }
}
