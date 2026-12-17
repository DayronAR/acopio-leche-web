<?php

declare(strict_types=1);

namespace Tests\Feature\Recetas;

use App\Application\InsumosLacteos\DarDeBajaInsumo;
use App\Application\Recetas\CambiarEstadoReceta;
use App\Application\Recetas\GuardarReceta;
use App\Domain\Enums\CategoriaProductoDerivado;
use App\Domain\Exceptions\InsumoInactivoException;
use App\Domain\Receta as RecetaDominio;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\Receta;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Invariante: una receta ACTIVA nunca puede referenciar un insumo dado de baja. Se prueba en los
 * dos lugares que pueden dejar una receta activa: GuardarReceta (crear/editar) y CambiarEstadoReceta
 * (reactivar). El único caso permitido es editar una receta que YA está inactiva sin reactivarla.
 */
class InvariantesInsumoInactivoTest extends TestCase
{
    use RefreshDatabase;

    private function crearRecetaConIngrediente(string $insumoId, string $nombreProducto = 'Queso fresco'): RecetaDominio
    {
        return app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: $nombreProducto,
            categoria: CategoriaProductoDerivado::QUESO,
            tiempoPreparacionMinutos: 30,
            tiempoProcesoMinutos: 60,
            temperaturaConservacion: '2-6 °C',
            ingredientes: [['insumoId' => $insumoId, 'cantidad' => 5.0]],
        );
    }

    public function test_guardar_receta_rechaza_crear_una_receta_activa_con_insumo_dado_de_baja(): void
    {
        $insumo = InsumoLacteo::factory()->create(['activo' => false]);

        $this->expectException(InsumoInactivoException::class);

        $this->crearRecetaConIngrediente($insumo->id);
    }

    public function test_guardar_receta_rechaza_editar_una_receta_activa_agregando_un_insumo_dado_de_baja(): void
    {
        $insumoOriginal = InsumoLacteo::factory()->create();
        $receta = $this->crearRecetaConIngrediente($insumoOriginal->id);

        $insumoInactivo = InsumoLacteo::factory()->create(['activo' => false]);

        $this->expectException(InsumoInactivoException::class);

        app(GuardarReceta::class)->ejecutar(
            id: $receta->id,
            nombreProducto: $receta->nombreProducto,
            categoria: $receta->categoria,
            tiempoPreparacionMinutos: $receta->tiempoPreparacionMinutos,
            tiempoProcesoMinutos: $receta->tiempoProcesoMinutos,
            temperaturaConservacion: $receta->temperaturaConservacion,
            ingredientes: [['insumoId' => $insumoInactivo->id, 'cantidad' => 3.0]],
        );
    }

    public function test_guardar_receta_permite_editar_una_receta_ya_inactiva_aunque_tenga_un_insumo_dado_de_baja(): void
    {
        $insumo = InsumoLacteo::factory()->create();
        $receta = $this->crearRecetaConIngrediente($insumo->id);

        app(CambiarEstadoReceta::class)->ejecutar($receta->id, activa: false);
        app(DarDeBajaInsumo::class)->ejecutar($insumo->id, Usuario::factory()->create()->id, confirmarConStock: true);

        // No debe lanzar InsumoInactivoException: la receta sigue (y queda) inactiva.
        $recetaEditada = app(GuardarReceta::class)->ejecutar(
            id: $receta->id,
            nombreProducto: 'Queso fresco (renombrado)',
            categoria: $receta->categoria,
            tiempoPreparacionMinutos: $receta->tiempoPreparacionMinutos,
            tiempoProcesoMinutos: $receta->tiempoProcesoMinutos,
            temperaturaConservacion: $receta->temperaturaConservacion,
            ingredientes: [['insumoId' => $insumo->id, 'cantidad' => 5.0]],
        );

        $this->assertSame('Queso fresco (renombrado)', $recetaEditada->nombreProducto);
        $this->assertFalse($recetaEditada->activa);
    }

    public function test_cambiar_estado_receta_bloquea_reactivar_si_tiene_un_insumo_dado_de_baja(): void
    {
        $insumo = InsumoLacteo::factory()->create(['nombre_insumo' => 'Cuajo líquido']);
        $receta = $this->crearRecetaConIngrediente($insumo->id);

        app(CambiarEstadoReceta::class)->ejecutar($receta->id, activa: false);
        app(DarDeBajaInsumo::class)->ejecutar($insumo->id, Usuario::factory()->create()->id, confirmarConStock: true);

        try {
            app(CambiarEstadoReceta::class)->ejecutar($receta->id, activa: true);
            $this->fail('Se esperaba InsumoInactivoException al reactivar la receta.');
        } catch (InsumoInactivoException $e) {
            $this->assertStringContainsString('Cuajo líquido', $e->getMessage());
        }

        $this->assertFalse((bool) Receta::findOrFail($receta->id)->activa);
    }
}
