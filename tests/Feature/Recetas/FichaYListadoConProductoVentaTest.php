<?php

declare(strict_types=1);

namespace Tests\Feature\Recetas;

use App\Application\ProductosVenta\GuardarProductoVenta;
use App\Application\Recetas\GuardarReceta;
use App\Domain\Enums\CategoriaProductoDerivado;
use App\Domain\Enums\RolUsuario;
use App\Domain\Enums\TipoAfectacionIgv;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * BUGS reportados desde la web (2026-09-21):
 * - Ficha técnica: ArgumentCountError en TipoAfectacionIgv::porcentaje() llamado sin la tasa
 *   vigente (Fase 4 le agregó ese parámetro) — ver resources/views/livewire/recetas/ficha.blade.php.
 * - Listado de recetas: mostraba siempre S/ 0.00 porque leía la columna `precio_venta_unidad`,
 *   eliminada de `recetas` en la Fase 2 (el precio vive en ProductoVenta desde entonces) — ver
 *   resources/views/livewire/recetas/index.blade.php.
 *
 * Estos tests rendericen la página real por HTTP (no solo el caso de uso) porque el bug estaba
 * exactamente en la vista, no en el dominio ni en la aplicación.
 */
class FichaYListadoConProductoVentaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]));
    }

    private function crearRecetaConProductoConfigurado(): string
    {
        $insumo = InsumoLacteo::factory()->create(['precio_por_unidad' => 1.0]);

        $receta = app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: 'Queso fresco de prueba',
            categoria: CategoriaProductoDerivado::QUESO,
            tiempoPreparacionMinutos: 30,
            tiempoProcesoMinutos: 60,
            temperaturaConservacion: '2-6 °C',
            ingredientes: [['insumoId' => $insumo->id, 'cantidad' => 1.0]],
        );

        app(GuardarProductoVenta::class)->ejecutar(
            recetaId: $receta->id,
            precioUnitario: 11.80, // neto = 10.00 al 18% de IGV
            precioMayorista: 9.00,
            cantidadMinimaMayorista: 5,
            tipoAfectacionIgv: TipoAfectacionIgv::GRAVADO,
        );

        return $receta->id;
    }

    private function crearRecetaSinProductoVinculado(): string
    {
        $insumo = InsumoLacteo::factory()->create(['precio_por_unidad' => 1.0]);

        return app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: 'Receta sin producto de prueba',
            categoria: CategoriaProductoDerivado::OTRO,
            tiempoPreparacionMinutos: 10,
            tiempoProcesoMinutos: 10,
            temperaturaConservacion: 'Ambiente',
            ingredientes: [['insumoId' => $insumo->id, 'cantidad' => 1.0]],
        )->id;
    }

    public function test_ficha_con_producto_configurado_muestra_precio_igv_y_margen(): void
    {
        $recetaId = $this->crearRecetaConProductoConfigurado();

        $response = $this->get(route('recetas.ficha', $recetaId));

        $response->assertOk();
        $response->assertSee('S/ 11.80'); // precio de venta al público
        $response->assertSee('18.00'); // tasa de IGV aplicada
        $response->assertSee('S/ 10.00'); // precio de venta neto
        $response->assertSee('S/ 9.00'); // margen (10.00 neto - 1.00 costo)
    }

    public function test_ficha_sin_producto_vinculado_no_muestra_cero_ni_precio_neto(): void
    {
        $recetaId = $this->crearRecetaSinProductoVinculado();

        $response = $this->get(route('recetas.ficha', $recetaId));

        $response->assertOk();
        $response->assertSee('Sin precio de venta configurado todavía');
        $response->assertDontSee('S/ 0.00');
        $response->assertDontSee('Precio de venta neto');
        $response->assertDontSee('Margen de beneficio neto');
    }

    public function test_listado_con_producto_configurado_muestra_el_precio_real(): void
    {
        $this->crearRecetaConProductoConfigurado();

        $response = $this->get(route('recetas.index'));

        $response->assertOk();
        $response->assertSee('S/ 11.80');
        $response->assertDontSee('S/ 0.00');
    }

    public function test_listado_sin_producto_vinculado_no_muestra_cero(): void
    {
        $this->crearRecetaSinProductoVinculado();

        $response = $this->get(route('recetas.index'));

        $response->assertOk();
        $response->assertSee('Sin producto de venta configurado');
        $response->assertDontSee('S/ 0.00');
    }
}
