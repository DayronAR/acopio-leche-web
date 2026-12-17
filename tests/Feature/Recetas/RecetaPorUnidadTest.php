<?php

declare(strict_types=1);

namespace Tests\Feature\Recetas;

use App\Application\ProduccionDerivados\CalcularConsumoProduccion;
use App\Application\ProduccionDerivados\RegistrarProduccionDerivado;
use App\Application\Recetas\GuardarReceta;
use App\Domain\Enums\CategoriaProductoDerivado;
use App\Domain\Exceptions\StockInsuficienteException;
use App\Infrastructure\Persistence\Eloquent\ConsumoInsumoProduccion;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * EXTENSIÓN CONFIRMADA (Fase 1.5, pedida por el interesado): una receta describe ingredientes
 * por UNA unidad; el consumo de una línea de producción es cantidad-por-unidad × unidades de esa
 * línea, calculado con bcmath (no con el operador `*` de float — decisión explícita del
 * interesado).
 */
class RecetaPorUnidadTest extends TestCase
{
    use RefreshDatabase;

    public function test_producir_30_unidades_consume_exactamente_la_cantidad_por_unidad_multiplicada(): void
    {
        $leche = InsumoLacteo::factory()->create(['nombre_insumo' => 'Leche', 'cantidad_disponible' => 1000.0]);
        $cuajo = InsumoLacteo::factory()->create(['nombre_insumo' => 'Cuajo', 'cantidad_disponible' => 1000.0]);

        $receta = app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: 'Queso fresco',
            categoria: CategoriaProductoDerivado::QUESO,
            tiempoPreparacionMinutos: 30,
            tiempoProcesoMinutos: 60,
            temperaturaConservacion: '2-6 °C',
            ingredientes: [
                ['insumoId' => $leche->id, 'cantidad' => 2.5],
                ['insumoId' => $cuajo->id, 'cantidad' => 0.5],
            ],
        );

        $requerimientos = app(CalcularConsumoProduccion::class)->ejecutar([['recetaId' => $receta->id, 'cantidadUnidades' => 30]]);
        $porInsumo = collect($requerimientos)->keyBy('insumoId');

        // assertSame (no assertEqualsWithDelta): prueba que no hay ruido de coma flotante, no
        // solo que el valor "se parece" al esperado.
        $this->assertSame(75.0, $porInsumo[$leche->id]->cantidadNecesaria);
        $this->assertSame(15.0, $porInsumo[$cuajo->id]->cantidadNecesaria);

        $usuario = Usuario::factory()->create();
        app(RegistrarProduccionDerivado::class)->ejecutar(
            lineas: [['recetaId' => $receta->id, 'cantidadUnidades' => 30]],
            codigoLote: 'LOTE-001',
            fechaProduccion: now()->toImmutable(),
            responsableId: $usuario->id,
            observaciones: null,
        );

        $this->assertSame(925.0, (float) $leche->refresh()->cantidad_disponible);
        $this->assertSame(985.0, (float) $cuajo->refresh()->cantidad_disponible);
    }

    public function test_bloquea_producir_30_si_el_stock_solo_alcanza_para_10_e_indica_el_faltante(): void
    {
        // Con 2.5 L/unidad, 10 unidades necesitan 25 L: dejamos el stock justo en eso.
        $leche = InsumoLacteo::factory()->create(['nombre_insumo' => 'Leche', 'cantidad_disponible' => 25.0]);

        $receta = app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: 'Queso fresco',
            categoria: CategoriaProductoDerivado::QUESO,
            tiempoPreparacionMinutos: 30,
            tiempoProcesoMinutos: 60,
            temperaturaConservacion: '2-6 °C',
            ingredientes: [['insumoId' => $leche->id, 'cantidad' => 2.5]],
        );

        $usuario = Usuario::factory()->create();

        try {
            app(RegistrarProduccionDerivado::class)->ejecutar(
                lineas: [['recetaId' => $receta->id, 'cantidadUnidades' => 30]],
                codigoLote: 'LOTE-002',
                fechaProduccion: now()->toImmutable(),
                responsableId: $usuario->id,
                observaciones: null,
            );
            $this->fail('Se esperaba StockInsuficienteException.');
        } catch (StockInsuficienteException $e) {
            $this->assertCount(1, $e->faltantes);
            $this->assertSame($leche->id, $e->faltantes[0]->insumoId);
            $this->assertSame(75.0, $e->faltantes[0]->cantidadNecesaria);
            $this->assertSame(25.0, $e->faltantes[0]->cantidadDisponible);
            $this->assertSame(50.0, $e->faltantes[0]->cantidadFaltante());
        }

        // No se descontó nada: el stock sigue intacto tras el bloqueo.
        $this->assertSame(25.0, (float) $leche->refresh()->cantidad_disponible);

        // Con 10 unidades sí alcanza (25 L exactos).
        app(RegistrarProduccionDerivado::class)->ejecutar(
            lineas: [['recetaId' => $receta->id, 'cantidadUnidades' => 10]],
            codigoLote: 'LOTE-003',
            fechaProduccion: now()->toImmutable(),
            responsableId: $usuario->id,
            observaciones: null,
        );

        $this->assertSame(0.0, (float) $leche->refresh()->cantidad_disponible);
    }

    public function test_el_costo_de_produccion_es_el_costo_unitario_por_las_unidades_redondeado_a_2_decimales(): void
    {
        $leche = InsumoLacteo::factory()->create(['precio_por_unidad' => 1.755, 'cantidad_disponible' => 1000.0]);

        $receta = app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: 'Queso fresco',
            categoria: CategoriaProductoDerivado::QUESO,
            tiempoPreparacionMinutos: 30,
            tiempoProcesoMinutos: 60,
            temperaturaConservacion: '2-6 °C',
            ingredientes: [['insumoId' => $leche->id, 'cantidad' => 2.5]],
        );

        $usuario = Usuario::factory()->create();

        $produccion = app(RegistrarProduccionDerivado::class)->ejecutar(
            lineas: [['recetaId' => $receta->id, 'cantidadUnidades' => 7]],
            codigoLote: 'LOTE-004',
            fechaProduccion: now()->toImmutable(),
            responsableId: $usuario->id,
            observaciones: null,
        );

        // consumo = 2.5 L/unidad * 7 unidades = 17.5 L; costo = 17.5 * 1.755 = 30.7125 -> redondeado 30.71
        $this->assertSame(30.71, $produccion->detalle[0]->costoTotal);

        $consumo = ConsumoInsumoProduccion::where('detalle_produccion_derivado_id', $produccion->detalle[0]->id)->firstOrFail();
        $this->assertSame(17.5, (float) $consumo->cantidad_consumida);
        $this->assertSame(1.755, (float) $consumo->costo_unitario_al_momento);
    }
}
