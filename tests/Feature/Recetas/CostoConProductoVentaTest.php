<?php

declare(strict_types=1);

namespace Tests\Feature\Recetas;

use App\Application\ProductosVenta\GuardarProductoVenta;
use App\Application\Recetas\CalcularCostosReceta;
use App\Application\Recetas\GuardarReceta;
use App\Domain\Enums\CategoriaProductoDerivado;
use App\Domain\Enums\TipoAfectacionIgv;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): el margen de una receta
 * solo se puede calcular si tiene un ProductoVenta vinculado y CONFIGURADO — si no, la ficha
 * técnica solo puede mostrar el costo por unidad.
 */
class CostoConProductoVentaTest extends TestCase
{
    use RefreshDatabase;

    private function crearReceta(): string
    {
        $insumo = InsumoLacteo::factory()->create(['precio_por_unidad' => 2.0]);

        return app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: 'Queso fresco',
            categoria: CategoriaProductoDerivado::QUESO,
            tiempoPreparacionMinutos: 30,
            tiempoProcesoMinutos: 60,
            temperaturaConservacion: '2-6 °C',
            ingredientes: [['insumoId' => $insumo->id, 'cantidad' => 3.0]],
        )->id;
    }

    public function test_sin_producto_vinculado_solo_muestra_el_costo_por_unidad(): void
    {
        $recetaId = $this->crearReceta();

        $costos = app(CalcularCostosReceta::class)->ejecutar($recetaId);

        $this->assertSame(6.0, $costos->costoPorUnidad);
        $this->assertNull($costos->precioVentaNeto);
        $this->assertNull($costos->margenPorUnidad);
        $this->assertNull($costos->porcentajeCostoSobreVenta);
    }

    public function test_con_producto_configurado_muestra_el_margen_con_el_precio_del_producto(): void
    {
        $recetaId = $this->crearReceta();

        app(GuardarProductoVenta::class)->ejecutar(
            recetaId: $recetaId,
            precioUnitario: 11.80, // neto = 10 (18% IGV)
            precioMayorista: 9.0,
            cantidadMinimaMayorista: 5,
            tipoAfectacionIgv: TipoAfectacionIgv::GRAVADO,
        );

        $costos = app(CalcularCostosReceta::class)->ejecutar($recetaId);

        $this->assertSame(6.0, $costos->costoPorUnidad);
        $this->assertEqualsWithDelta(10.0, $costos->precioVentaNeto, 0.001);
        $this->assertEqualsWithDelta(4.0, $costos->margenPorUnidad, 0.001);
    }
}
