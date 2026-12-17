<?php

declare(strict_types=1);

namespace Tests\Feature\Compras;

use App\Application\Compras\RegistrarCompra;
use App\Application\InsumosLacteos\CrearInsumoLacteo;
use App\Application\InsumosLacteos\DarDeBajaInsumo;
use App\Domain\Enums\OrigenIngresoInsumo;
use App\Domain\Enums\UnidadMedida;
use App\Domain\Exceptions\InsumoInactivoException;
use App\Domain\Exceptions\InsumoOrigenIncorrectoException;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\LineaCompra;
use App\Infrastructure\Persistence\Eloquent\MovimientoInsumo;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * RegistrarCompra suma stock, recalcula el costo promedio ponderado exacto, y respeta el origen
 * de cada insumo.
 */
class RegistrarCompraTest extends TestCase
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

    public function test_la_compra_suma_stock_y_recalcula_el_promedio_exacto(): void
    {
        $insumoId = $this->crearInsumoCompra(cantidadInicial: 50, precioInicial: 0.80);
        $usuario = Usuario::factory()->create();

        $compra = app(RegistrarCompra::class)->ejecutar(
            numeroComprobante: 'F001-000123',
            lineas: [['insumoId' => $insumoId, 'cantidad' => 30, 'costoUnitario' => 1.00]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );

        $insumo = InsumoLacteo::find($insumoId);
        $this->assertSame(80.0, (float) $insumo->cantidad_disponible);
        $this->assertSame(0.875, (float) $insumo->precio_por_unidad); // (50*0.80 + 30*1.00) / 80

        $linea = LineaCompra::where('compra_id', $compra->id)->firstOrFail();
        $this->assertSame(30.0, (float) $linea->cantidad);
        $this->assertSame(1.00, (float) $linea->costo_unitario);
        $this->assertSame(30.00, (float) $linea->subtotal);

        $movimiento = MovimientoInsumo::where('insumo_id', $insumoId)->where('tipo', 'INGRESO_COMPRA')->first();
        $this->assertNotNull($movimiento);
        $this->assertSame($compra->id, $movimiento->compra_id);
        $this->assertSame(30.0, (float) $movimiento->cantidad);
    }

    public function test_dos_compras_seguidas_recalculan_el_promedio_correctamente(): void
    {
        $insumoId = $this->crearInsumoCompra(cantidadInicial: 100, precioInicial: 1.00);
        $usuario = Usuario::factory()->create();

        app(RegistrarCompra::class)->ejecutar(
            numeroComprobante: 'F001-000001',
            lineas: [['insumoId' => $insumoId, 'cantidad' => 50, 'costoUnitario' => 1.20]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );
        // (100*1.00 + 50*1.20) / 150 = 160/150 = 1.0667
        $this->assertSame(1.0667, (float) InsumoLacteo::find($insumoId)->precio_por_unidad);

        app(RegistrarCompra::class)->ejecutar(
            numeroComprobante: 'F001-000002',
            lineas: [['insumoId' => $insumoId, 'cantidad' => 50, 'costoUnitario' => 1.50]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );
        // (150*1.0667 + 50*1.50) / 200 = (160.005 + 75) / 200 = 1.175025 -> redondeado 1.1750
        $this->assertSame(1.175, (float) InsumoLacteo::find($insumoId)->precio_por_unidad);
        $this->assertSame(200.0, (float) InsumoLacteo::find($insumoId)->cantidad_disponible);
    }

    public function test_rechaza_comprar_un_insumo_dado_de_baja(): void
    {
        $insumoId = $this->crearInsumoCompra(cantidadInicial: 10, precioInicial: 1.00);
        $usuario = Usuario::factory()->create();
        app(DarDeBajaInsumo::class)->ejecutar($insumoId, $usuario->id, confirmarConStock: true);

        $this->expectException(InsumoInactivoException::class);

        app(RegistrarCompra::class)->ejecutar(
            numeroComprobante: 'F001-000001',
            lineas: [['insumoId' => $insumoId, 'cantidad' => 10, 'costoUnitario' => 1.00]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );
    }

    public function test_rechaza_comprar_un_insumo_de_origen_acopio(): void
    {
        $insumoId = app(CrearInsumoLacteo::class)->ejecutar(
            nombreInsumo: 'Leche cruda',
            unidadMedida: UnidadMedida::LITRO,
            precioPorUnidad: 1.70,
            stockMinimo: 10,
            cantidadInicial: 100,
            origenIngreso: OrigenIngresoInsumo::ACOPIO,
        )->id;
        $usuario = Usuario::factory()->create();

        $this->expectException(InsumoOrigenIncorrectoException::class);

        app(RegistrarCompra::class)->ejecutar(
            numeroComprobante: 'F001-000001',
            lineas: [['insumoId' => $insumoId, 'cantidad' => 10, 'costoUnitario' => 1.70]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );
    }
}
