<?php

declare(strict_types=1);

namespace Tests\Feature\ProductosVenta;

use App\Application\ProductosVenta\GuardarProductoVenta;
use App\Application\Recetas\CambiarEstadoReceta;
use App\Application\Recetas\GuardarReceta;
use App\Domain\Enums\CategoriaProductoDerivado;
use App\Domain\Enums\EstadoProductoVenta;
use App\Domain\Enums\TipoAfectacionIgv;
use App\Domain\Exceptions\OrigenInactivoException;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\ProductoVenta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuardarProductoVentaTest extends TestCase
{
    use RefreshDatabase;

    private function crearReceta(): string
    {
        $insumo = InsumoLacteo::factory()->create();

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

    public function test_crea_el_producto_de_venta_si_la_receta_todavia_no_tiene_uno(): void
    {
        $recetaId = $this->crearReceta();
        $this->assertSame(0, ProductoVenta::count());

        $producto = app(GuardarProductoVenta::class)->ejecutar(
            recetaId: $recetaId,
            precioUnitario: 10.0,
            precioMayorista: 8.0,
            cantidadMinimaMayorista: 5,
            tipoAfectacionIgv: TipoAfectacionIgv::GRAVADO,
        );

        $modelo = ProductoVenta::findOrFail($producto->id);
        $this->assertSame(EstadoProductoVenta::CONFIGURADO, $modelo->estado);
        $this->assertSame($recetaId, $modelo->receta_id);
        $this->assertSame('Queso fresco', $modelo->nombre);
        $this->assertSame(0, $modelo->stock_propio);
    }

    public function test_reguardar_actualiza_el_mismo_producto_sin_tocar_su_stock(): void
    {
        $recetaId = $this->crearReceta();

        $primero = app(GuardarProductoVenta::class)->ejecutar(
            recetaId: $recetaId,
            precioUnitario: 10.0,
            precioMayorista: 8.0,
            cantidadMinimaMayorista: 5,
            tipoAfectacionIgv: TipoAfectacionIgv::GRAVADO,
        );

        ProductoVenta::where('id', $primero->id)->update(['stock_propio' => 7]);

        $segundo = app(GuardarProductoVenta::class)->ejecutar(
            recetaId: $recetaId,
            precioUnitario: 12.0,
            precioMayorista: 9.0,
            cantidadMinimaMayorista: 6,
            tipoAfectacionIgv: TipoAfectacionIgv::GRAVADO,
        );

        $this->assertSame($primero->id, $segundo->id);
        $this->assertSame(1, ProductoVenta::count());

        $modelo = ProductoVenta::findOrFail($segundo->id);
        $this->assertSame(12.0, $modelo->precio_unitario);
        $this->assertSame(7, $modelo->stock_propio);
    }

    public function test_rechaza_precios_invalidos(): void
    {
        $recetaId = $this->crearReceta();

        $this->expectException(\InvalidArgumentException::class);

        app(GuardarProductoVenta::class)->ejecutar(
            recetaId: $recetaId,
            precioUnitario: 10.0,
            precioMayorista: 10.0, // igual al unitario: inválido
            cantidadMinimaMayorista: 5,
            tipoAfectacionIgv: TipoAfectacionIgv::GRAVADO,
        );

        $this->assertSame(0, ProductoVenta::count());
    }

    public function test_rechaza_vincular_a_una_receta_dada_de_baja(): void
    {
        $recetaId = $this->crearReceta();
        app(CambiarEstadoReceta::class)->ejecutar($recetaId, activa: false);

        $this->expectException(OrigenInactivoException::class);

        app(GuardarProductoVenta::class)->ejecutar(
            recetaId: $recetaId,
            precioUnitario: 10.0,
            precioMayorista: 8.0,
            cantidadMinimaMayorista: 5,
            tipoAfectacionIgv: TipoAfectacionIgv::GRAVADO,
        );
    }
}
