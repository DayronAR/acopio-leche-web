<?php

declare(strict_types=1);

namespace Tests\Feature\ProduccionDerivados;

use App\Application\ProduccionDerivados\AnularProduccionDerivado;
use App\Application\ProduccionDerivados\RegistrarProduccionDerivado;
use App\Application\ProductosVenta\GuardarProductoVenta;
use App\Application\ProductosVenta\SumarProduccionesSinStock;
use App\Application\Recetas\GuardarReceta;
use App\Domain\Enums\CategoriaProductoDerivado;
use App\Domain\Enums\EstadoProductoVenta;
use App\Domain\Enums\TipoAfectacionIgv;
use App\Domain\Repositories\ProductoVentaRepositorio;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\MovimientoProductoVenta;
use App\Infrastructure\Persistence\Eloquent\ProductoVenta;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Bug reportado: se produjo una receta antes de ponerle precio (todavía sin producto de venta);
 * al guardar el precio el producto nacía con stock 0, y anular esa producción quedaba bloqueado
 * diciendo que "ya se vendió".
 */
class ProduccionAntesDelPrecioTest extends TestCase
{
    use RefreshDatabase;

    private function receta(): string
    {
        $insumo = InsumoLacteo::factory()->create(['cantidad_disponible' => 100.0]);

        return app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: 'Queso 5kg',
            categoria: CategoriaProductoDerivado::QUESO,
            tiempoPreparacionMinutos: 30,
            tiempoProcesoMinutos: 60,
            temperaturaConservacion: '2-6 °C',
            ingredientes: [['insumoId' => $insumo->id, 'cantidad' => 1.0]],
        )->id;
    }

    private function producir(string $recetaId, int $unidades)
    {
        return app(RegistrarProduccionDerivado::class)->ejecutar(
            lineas: [['recetaId' => $recetaId, 'cantidadUnidades' => $unidades]],
            codigoLote: 'LOTE-'.Str::random(4),
            fechaProduccion: now()->toImmutable(),
            responsableId: Usuario::factory()->create()->id,
            observaciones: null,
        );
    }

    private function ponerPrecio(string $recetaId): string
    {
        return app(GuardarProductoVenta::class)->ejecutar(
            recetaId: $recetaId,
            precioUnitario: 25.0,
            precioMayorista: 20.0,
            cantidadMinimaMayorista: 5,
            tipoAfectacionIgv: TipoAfectacionIgv::GRAVADO,
        )->id;
    }

    public function test_al_ponerle_precio_el_producto_nace_con_lo_ya_producido(): void
    {
        $recetaId = $this->receta();
        $this->producir($recetaId, 1);
        $this->producir($recetaId, 2);

        $productoId = $this->ponerPrecio($recetaId);

        $this->assertSame(3, ProductoVenta::find($productoId)->stock_propio);
        $this->assertSame(2, MovimientoProductoVenta::where('producto_venta_id', $productoId)->count());
    }

    public function test_volver_a_guardar_el_precio_no_suma_otra_vez(): void
    {
        $recetaId = $this->receta();
        $this->producir($recetaId, 1);
        $productoId = $this->ponerPrecio($recetaId);

        $this->ponerPrecio($recetaId);
        $this->producir($recetaId, 4);

        $this->assertSame(5, ProductoVenta::find($productoId)->stock_propio);
    }

    public function test_una_produccion_anulada_antes_del_precio_no_suma(): void
    {
        $recetaId = $this->receta();
        $produccion = $this->producir($recetaId, 3);
        app(AnularProduccionDerivado::class)->ejecutar($produccion->id, $produccion->detalle[0]->id, now()->toImmutable());

        $productoId = $this->ponerPrecio($recetaId);

        $this->assertSame(0, ProductoVenta::find($productoId)->stock_propio);
    }

    public function test_datos_ya_rotos_se_corrigen_y_se_puede_anular(): void
    {
        // Como quedaron en producción: producto con stock 0 y una producción previa que no sumó.
        $recetaId = $this->receta();
        $produccion = $this->producir($recetaId, 1);
        $productoId = (string) Str::uuid();
        ProductoVenta::forceCreate([
            'id' => $productoId, 'nombre' => 'Queso 5kg', 'unidad_medida' => 'UNIDAD',
            'estado' => EstadoProductoVenta::CONFIGURADO->value, 'receta_id' => $recetaId, 'stock_propio' => 0,
            'precio_unitario' => 25, 'precio_mayorista' => 20, 'cantidad_minima_mayorista' => 5, 'tipo_afectacion_igv' => 'GRAVADO',
        ]);

        // Antes de corregirlos, anular ya no se bloquea con "ya se vendió" ni deja el stock negativo.
        app(AnularProduccionDerivado::class)->ejecutar($produccion->id, $produccion->detalle[0]->id, now()->toImmutable());
        $this->assertSame(0, ProductoVenta::find($productoId)->stock_propio);

        $otra = $this->producir($recetaId, 2);
        MovimientoProductoVenta::where('produccion_derivado_id', $otra->id)->delete();
        ProductoVenta::whereKey($productoId)->update(['stock_propio' => 0]);

        app(SumarProduccionesSinStock::class)->ejecutar(app(ProductoVentaRepositorio::class)->buscarPorId($productoId));

        $this->assertSame(2, ProductoVenta::find($productoId)->stock_propio);
    }
}
