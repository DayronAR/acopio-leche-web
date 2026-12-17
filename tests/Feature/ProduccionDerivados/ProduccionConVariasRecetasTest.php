<?php

declare(strict_types=1);

namespace Tests\Feature\ProduccionDerivados;

use App\Application\ProduccionDerivados\AnularProduccionDerivado;
use App\Application\ProduccionDerivados\RegistrarProduccionDerivado;
use App\Application\ProductosVenta\GuardarProductoVenta;
use App\Application\Recetas\GuardarReceta;
use App\Domain\Enums\CategoriaProductoDerivado;
use App\Domain\Enums\TipoAfectacionIgv;
use App\Domain\Exceptions\RecetaDuplicadaEnProduccionException;
use App\Domain\Exceptions\StockInsuficienteException;
use App\Domain\Receta;
use App\Domain\Repositories\ProduccionDerivadoRepositorio;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\ProductoVenta;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Producción del día con varias recetas (Fase 3, ver App\Domain\ProduccionDerivado): una
 * cabecera con 2 o más líneas, cada una con su propia receta, cantidad, costo, consumos y
 * anulación — nunca de la producción entera.
 */
class ProduccionConVariasRecetasTest extends TestCase
{
    use RefreshDatabase;

    private function crearRecetaConIngrediente(string $nombre, string $insumoId, float $cantidadPorUnidad): Receta
    {
        return app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: $nombre,
            categoria: CategoriaProductoDerivado::QUESO,
            tiempoPreparacionMinutos: 30,
            tiempoProcesoMinutos: 60,
            temperaturaConservacion: '2-6 °C',
            ingredientes: [['insumoId' => $insumoId, 'cantidad' => $cantidadPorUnidad]],
        );
    }

    public function test_registrar_produccion_con_dos_recetas_crea_una_linea_por_receta(): void
    {
        $insumoA = InsumoLacteo::factory()->create(['cantidad_disponible' => 1000.0]);
        $insumoB = InsumoLacteo::factory()->create(['cantidad_disponible' => 1000.0]);
        $recetaA = $this->crearRecetaConIngrediente('Queso', $insumoA->id, 2.0);
        $recetaB = $this->crearRecetaConIngrediente('Yogurt', $insumoB->id, 1.0);
        $usuario = Usuario::factory()->create();

        $produccion = app(RegistrarProduccionDerivado::class)->ejecutar(
            lineas: [
                ['recetaId' => $recetaA->id, 'cantidadUnidades' => 10],
                ['recetaId' => $recetaB->id, 'cantidadUnidades' => 5],
            ],
            codigoLote: 'LOTE-MULTI-001',
            fechaProduccion: now()->toImmutable(),
            responsableId: $usuario->id,
            observaciones: 'Turno de la mañana',
        );

        $this->assertCount(2, $produccion->detalle);
        $this->assertSame($recetaA->id, $produccion->detalle[0]->recetaId);
        $this->assertSame(10, $produccion->detalle[0]->cantidadUnidadesProducidas);
        $this->assertSame($recetaB->id, $produccion->detalle[1]->recetaId);
        $this->assertSame(5, $produccion->detalle[1]->cantidadUnidadesProducidas);
        $this->assertSame('Turno de la mañana', $produccion->observaciones);

        $this->assertDatabaseCount('detalle_produccion_derivado', 2);
        $this->assertSame(980.0, (float) $insumoA->refresh()->cantidad_disponible); // 1000 - 2*10
        $this->assertSame(995.0, (float) $insumoB->refresh()->cantidad_disponible); // 1000 - 1*5
    }

    public function test_rechaza_la_misma_receta_repetida_en_las_lineas(): void
    {
        $insumo = InsumoLacteo::factory()->create(['cantidad_disponible' => 1000.0]);
        $receta = $this->crearRecetaConIngrediente('Queso', $insumo->id, 1.0);
        $usuario = Usuario::factory()->create();

        $this->expectException(RecetaDuplicadaEnProduccionException::class);

        app(RegistrarProduccionDerivado::class)->ejecutar(
            lineas: [
                ['recetaId' => $receta->id, 'cantidadUnidades' => 5],
                ['recetaId' => $receta->id, 'cantidadUnidades' => 3],
            ],
            codigoLote: 'LOTE-DUP',
            fechaProduccion: now()->toImmutable(),
            responsableId: $usuario->id,
            observaciones: null,
        );
    }

    /**
     * 10 unidades de Queso A (6/unidad = 60) y 11 de Queso B (5/unidad = 55): cada receta por
     * separado (60 y 55) no excede el stock de 100, pero la SUMA (115) sí — debe bloquear igual,
     * no solo cuando una receta sola ya se pasa.
     */
    public function test_dos_recetas_que_comparten_un_insumo_bloquean_si_la_suma_no_alcanza(): void
    {
        $insumo = InsumoLacteo::factory()->create(['cantidad_disponible' => 100.0]);
        $recetaA = $this->crearRecetaConIngrediente('Queso A', $insumo->id, 6.0);
        $recetaB = $this->crearRecetaConIngrediente('Queso B', $insumo->id, 5.0);
        $usuario = Usuario::factory()->create();

        try {
            app(RegistrarProduccionDerivado::class)->ejecutar(
                lineas: [
                    ['recetaId' => $recetaA->id, 'cantidadUnidades' => 10],
                    ['recetaId' => $recetaB->id, 'cantidadUnidades' => 11],
                ],
                codigoLote: 'LOTE-COMPARTIDO',
                fechaProduccion: now()->toImmutable(),
                responsableId: $usuario->id,
                observaciones: null,
            );
            $this->fail('Se esperaba StockInsuficienteException.');
        } catch (StockInsuficienteException $e) {
            $this->assertCount(1, $e->faltantes);
            $this->assertSame($insumo->id, $e->faltantes[0]->insumoId);
            $this->assertSame(115.0, $e->faltantes[0]->cantidadNecesaria);
            $this->assertSame(100.0, $e->faltantes[0]->cantidadDisponible);
        }

        $this->assertSame(100.0, (float) $insumo->refresh()->cantidad_disponible);
        $this->assertDatabaseCount('producciones_derivado', 0);
    }

    public function test_cada_linea_suma_al_stock_propio_de_su_propio_producto_vinculado(): void
    {
        $insumoA = InsumoLacteo::factory()->create(['cantidad_disponible' => 1000.0]);
        $insumoB = InsumoLacteo::factory()->create(['cantidad_disponible' => 1000.0]);
        $recetaA = $this->crearRecetaConIngrediente('Queso', $insumoA->id, 1.0);
        $recetaB = $this->crearRecetaConIngrediente('Yogurt', $insumoB->id, 1.0);
        $usuario = Usuario::factory()->create();

        $productoQuesoId = app(GuardarProductoVenta::class)->ejecutar(
            recetaId: $recetaA->id,
            precioUnitario: 10.0,
            precioMayorista: 8.0,
            cantidadMinimaMayorista: 5,
            tipoAfectacionIgv: TipoAfectacionIgv::GRAVADO,
        )->id;
        // Yogurt no tiene producto de venta vinculado: no debe bloquear ni afectar a la otra línea.

        app(RegistrarProduccionDerivado::class)->ejecutar(
            lineas: [
                ['recetaId' => $recetaA->id, 'cantidadUnidades' => 10],
                ['recetaId' => $recetaB->id, 'cantidadUnidades' => 20],
            ],
            codigoLote: 'LOTE-MULTI-002',
            fechaProduccion: now()->toImmutable(),
            responsableId: $usuario->id,
            observaciones: null,
        );

        $this->assertSame(10, ProductoVenta::find($productoQuesoId)->stock_propio);
        $this->assertSame(1, ProductoVenta::count()); // Yogurt no tiene producto de venta, no se creó ninguno de más
    }

    public function test_anular_una_linea_no_toca_los_consumos_ni_el_stock_de_las_demas_lineas(): void
    {
        $insumoA = InsumoLacteo::factory()->create(['cantidad_disponible' => 1000.0]);
        $insumoB = InsumoLacteo::factory()->create(['cantidad_disponible' => 1000.0]);
        $recetaA = $this->crearRecetaConIngrediente('Queso', $insumoA->id, 2.0);
        $recetaB = $this->crearRecetaConIngrediente('Yogurt', $insumoB->id, 1.0);
        $usuario = Usuario::factory()->create();

        $produccion = app(RegistrarProduccionDerivado::class)->ejecutar(
            lineas: [
                ['recetaId' => $recetaA->id, 'cantidadUnidades' => 10],
                ['recetaId' => $recetaB->id, 'cantidadUnidades' => 5],
            ],
            codigoLote: 'LOTE-MULTI-003',
            fechaProduccion: now()->toImmutable(),
            responsableId: $usuario->id,
            observaciones: null,
        );

        $this->assertSame(980.0, (float) $insumoA->refresh()->cantidad_disponible);
        $this->assertSame(995.0, (float) $insumoB->refresh()->cantidad_disponible);

        $detalleQuesoId = $produccion->detalle[0]->id;
        app(AnularProduccionDerivado::class)->ejecutar($produccion->id, $detalleQuesoId, now()->toImmutable());

        // Solo se repuso el insumo de la línea anulada (Queso); Yogurt sigue con su stock consumido.
        $this->assertSame(1000.0, (float) $insumoA->refresh()->cantidad_disponible);
        $this->assertSame(995.0, (float) $insumoB->refresh()->cantidad_disponible);

        $produccionActualizada = app(ProduccionDerivadoRepositorio::class)->buscarPorId($produccion->id);
        $lineaQueso = collect($produccionActualizada->detalle)->firstWhere('id', $detalleQuesoId);
        $lineaYogurt = collect($produccionActualizada->detalle)->firstWhere('recetaId', $recetaB->id);

        $this->assertTrue($lineaQueso->anulada);
        $this->assertFalse($lineaYogurt->anulada);
        $this->assertFalse($produccionActualizada->estaCompletamenteAnulada());
    }

    public function test_anular_todas_las_lineas_deja_la_produccion_completamente_anulada(): void
    {
        $insumoA = InsumoLacteo::factory()->create(['cantidad_disponible' => 1000.0]);
        $insumoB = InsumoLacteo::factory()->create(['cantidad_disponible' => 1000.0]);
        $recetaA = $this->crearRecetaConIngrediente('Queso', $insumoA->id, 2.0);
        $recetaB = $this->crearRecetaConIngrediente('Yogurt', $insumoB->id, 1.0);
        $usuario = Usuario::factory()->create();

        $produccion = app(RegistrarProduccionDerivado::class)->ejecutar(
            lineas: [
                ['recetaId' => $recetaA->id, 'cantidadUnidades' => 10],
                ['recetaId' => $recetaB->id, 'cantidadUnidades' => 5],
            ],
            codigoLote: 'LOTE-MULTI-004',
            fechaProduccion: now()->toImmutable(),
            responsableId: $usuario->id,
            observaciones: null,
        );

        $anular = app(AnularProduccionDerivado::class);
        $repositorio = app(ProduccionDerivadoRepositorio::class);

        $anular->ejecutar($produccion->id, $produccion->detalle[0]->id, now()->toImmutable());
        $this->assertFalse($repositorio->buscarPorId($produccion->id)->estaCompletamenteAnulada());

        $anular->ejecutar($produccion->id, $produccion->detalle[1]->id, now()->toImmutable());
        $this->assertTrue($repositorio->buscarPorId($produccion->id)->estaCompletamenteAnulada());

        $this->assertSame(1000.0, (float) $insumoA->refresh()->cantidad_disponible);
        $this->assertSame(1000.0, (float) $insumoB->refresh()->cantidad_disponible);
    }
}
