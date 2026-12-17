<?php

declare(strict_types=1);

namespace Tests\Feature\Compras;

use App\Application\Compras\AnularCompra;
use App\Application\Compras\RegistrarCompra;
use App\Application\InsumosLacteos\CrearInsumoLacteo;
use App\Application\ProduccionDerivados\RegistrarProduccionDerivado;
use App\Application\Recetas\GuardarReceta;
use App\Domain\Enums\CategoriaProductoDerivado;
use App\Domain\Enums\OrigenIngresoInsumo;
use App\Domain\Enums\UnidadMedida;
use App\Domain\Exceptions\CompraYaAnuladaException;
use App\Domain\Exceptions\StockInsumoInsuficienteParaAnularCompraException;
use App\Infrastructure\Persistence\Eloquent\Compra;
use App\Infrastructure\Persistence\Eloquent\DetalleProduccionDerivado;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\MovimientoInsumo;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): AnularCompra repone
 * stock, recalcula el costo promedio ponderado desde el historial de ingresos vigente, bloquea
 * si ya se consumió parte del stock que aportó, y nunca altera el costo de una producción ya
 * registrada.
 */
class AnularCompraTest extends TestCase
{
    use RefreshDatabase;

    private function crearInsumoCompra(float $cantidadInicial, float $precioInicial): string
    {
        return app(CrearInsumoLacteo::class)->ejecutar(
            nombreInsumo: 'Cuajo en polvo',
            unidadMedida: UnidadMedida::GRAMO,
            precioPorUnidad: $precioInicial,
            stockMinimo: 5,
            cantidadInicial: $cantidadInicial,
            origenIngreso: OrigenIngresoInsumo::COMPRA,
        )->id;
    }

    public function test_anular_repone_el_stock(): void
    {
        $insumoId = $this->crearInsumoCompra(cantidadInicial: 100, precioInicial: 1.00);
        $usuario = Usuario::factory()->create();

        $compra = app(RegistrarCompra::class)->ejecutar(
            numeroComprobante: 'F001-000001',
            lineas: [['insumoId' => $insumoId, 'cantidad' => 50, 'costoUnitario' => 1.20]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );
        $this->assertSame(150.0, (float) InsumoLacteo::find($insumoId)->cantidad_disponible);

        app(AnularCompra::class)->ejecutar($compra->id, 'Producto no coincide con el pedido', $usuario->id, now()->toImmutable());

        $this->assertSame(100.0, (float) InsumoLacteo::find($insumoId)->cantidad_disponible);
        $this->assertSame(1.00, (float) InsumoLacteo::find($insumoId)->precio_por_unidad); // vuelve al ingreso inicial
        $this->assertTrue((bool) Compra::find($compra->id)->anulada);

        $reversion = MovimientoInsumo::where('insumo_id', $insumoId)->where('tipo', 'REVERSION_COMPRA')->first();
        $this->assertNotNull($reversion);
        $this->assertSame($compra->id, $reversion->compra_id);
        $this->assertSame(50.0, (float) $reversion->cantidad);

        // El IngresoCompra original queda intacto.
        $this->assertNotNull(MovimientoInsumo::where('insumo_id', $insumoId)->where('tipo', 'INGRESO_COMPRA')->first());
    }

    public function test_anular_con_compras_intercaladas_recalcula_el_promedio_correctamente(): void
    {
        $insumoId = $this->crearInsumoCompra(cantidadInicial: 100, precioInicial: 1.00);
        $usuario = Usuario::factory()->create();

        $compraA = app(RegistrarCompra::class)->ejecutar(
            numeroComprobante: 'F001-000001',
            lineas: [['insumoId' => $insumoId, 'cantidad' => 50, 'costoUnitario' => 1.20]],
            fecha: now()->subDays(2)->toImmutable(),
            usuarioId: $usuario->id,
        );
        app(RegistrarCompra::class)->ejecutar(
            numeroComprobante: 'F001-000002',
            lineas: [['insumoId' => $insumoId, 'cantidad' => 50, 'costoUnitario' => 1.50]],
            fecha: now()->subDay()->toImmutable(),
            usuarioId: $usuario->id,
        );
        // Antes de anular: (100*1 + 50*1.2 + 50*1.5) / 200 = 1.175 (ver RegistrarCompraTest)
        $this->assertSame(1.175, (float) InsumoLacteo::find($insumoId)->precio_por_unidad);

        // Anula la compra INTERMEDIA (A), no la última — el caso realmente difícil de recalcular.
        app(AnularCompra::class)->ejecutar($compraA->id, 'Precio de compra incorrecto', $usuario->id, now()->toImmutable());

        // Recalculado SOLO sobre los ingresos vigentes (inicial + compra B, sin la A anulada):
        // (100*1.00 + 50*1.50) / 150 = 175/150 = 1.1667
        $this->assertSame(1.1667, (float) InsumoLacteo::find($insumoId)->precio_por_unidad);
        $this->assertSame(150.0, (float) InsumoLacteo::find($insumoId)->cantidad_disponible); // 200 - 50 repuestas
    }

    public function test_anular_ya_anulada_es_rechazada(): void
    {
        $insumoId = $this->crearInsumoCompra(cantidadInicial: 100, precioInicial: 1.00);
        $usuario = Usuario::factory()->create();

        $compra = app(RegistrarCompra::class)->ejecutar(
            numeroComprobante: 'F001-000001',
            lineas: [['insumoId' => $insumoId, 'cantidad' => 50, 'costoUnitario' => 1.20]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );
        app(AnularCompra::class)->ejecutar($compra->id, 'Motivo', $usuario->id, now()->toImmutable());

        $this->expectException(CompraYaAnuladaException::class);

        app(AnularCompra::class)->ejecutar($compra->id, 'Segundo intento', $usuario->id, now()->toImmutable());
    }

    public function test_anular_compra_ya_consumida_es_bloqueada_con_el_faltante(): void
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
        $usuario = Usuario::factory()->create();

        $compra = app(RegistrarCompra::class)->ejecutar(
            numeroComprobante: 'F001-000001',
            lineas: [['insumoId' => $insumo->id, 'cantidad' => 30, 'costoUnitario' => 1.20]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );

        // Consume 1010 unidades (deja el insumo con menos de lo que la compra aportó: quedan
        // 1000+30-1010=20, menos que las 30 que la compra dio).
        app(RegistrarProduccionDerivado::class)->ejecutar(
            lineas: [['recetaId' => $receta->id, 'cantidadUnidades' => 1010]],
            codigoLote: 'LOTE-001',
            fechaProduccion: now()->toImmutable(),
            responsableId: $usuario->id,
            observaciones: null,
        );

        try {
            app(AnularCompra::class)->ejecutar($compra->id, 'Motivo', $usuario->id, now()->toImmutable());
            $this->fail('Se esperaba StockInsumoInsuficienteParaAnularCompraException.');
        } catch (StockInsumoInsuficienteParaAnularCompraException $e) {
            $this->assertSame(30.0, $e->faltantes[0]->cantidadAportada);
            $this->assertSame(20.0, $e->faltantes[0]->cantidadDisponible);
        }

        $this->assertFalse((bool) Compra::find($compra->id)->anulada);
    }

    public function test_costo_de_una_produccion_anterior_no_cambia_tras_anular_una_compra_posterior(): void
    {
        $insumoId = $this->crearInsumoCompra(cantidadInicial: 100, precioInicial: 1.00);
        $usuario = Usuario::factory()->create();

        $receta = app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: 'Queso fresco',
            categoria: CategoriaProductoDerivado::QUESO,
            tiempoPreparacionMinutos: 30,
            tiempoProcesoMinutos: 60,
            temperaturaConservacion: '2-6 °C',
            ingredientes: [['insumoId' => $insumoId, 'cantidad' => 1.0]],
        );

        $produccion = app(RegistrarProduccionDerivado::class)->ejecutar(
            lineas: [['recetaId' => $receta->id, 'cantidadUnidades' => 10]],
            codigoLote: 'LOTE-001',
            fechaProduccion: now()->toImmutable(),
            responsableId: $usuario->id,
            observaciones: null,
        );
        $this->assertSame(10.0, (float) $produccion->detalle[0]->costoTotal); // 10 x 1.00 (precio vigente al producir)

        $compra = app(RegistrarCompra::class)->ejecutar(
            numeroComprobante: 'F001-000001',
            lineas: [['insumoId' => $insumoId, 'cantidad' => 50, 'costoUnitario' => 5.00]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );
        app(AnularCompra::class)->ejecutar($compra->id, 'Motivo', $usuario->id, now()->toImmutable());

        $this->assertSame(10.0, (float) DetalleProduccionDerivado::find($produccion->detalle[0]->id)->costo_total);
    }
}
