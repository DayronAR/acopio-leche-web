<?php

declare(strict_types=1);

namespace Tests\Feature\ProduccionDerivados;

use App\Application\InsumosLacteos\DarDeBajaInsumo;
use App\Application\ProduccionDerivados\AnularProduccionDerivado;
use App\Application\ProduccionDerivados\RegistrarProduccionDerivado;
use App\Application\Recetas\CambiarEstadoReceta;
use App\Application\Recetas\GuardarReceta;
use App\Domain\Enums\CategoriaProductoDerivado;
use App\Domain\Exceptions\InsumoInactivoException;
use App\Domain\InsumoLacteo as InsumoLacteoDominio;
use App\Domain\Receta;
use App\Domain\Repositories\InsumoLacteoRepositorio;
use App\Infrastructure\Persistence\Eloquent\ConsumoInsumoProduccion;
use App\Infrastructure\Persistence\Eloquent\DetalleProduccionDerivado;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReglasInsumoInactivoTest extends TestCase
{
    use RefreshDatabase;

    private function crearRecetaConIngrediente(string $insumoId): Receta
    {
        return app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: 'Queso fresco',
            categoria: CategoriaProductoDerivado::QUESO,
            tiempoPreparacionMinutos: 30,
            tiempoProcesoMinutos: 60,
            temperaturaConservacion: '2-6 °C',
            ingredientes: [['insumoId' => $insumoId, 'cantidad' => 10.0]],
        );
    }

    /**
     * En uso normal, GuardarReceta/CambiarEstadoReceta ya impiden que una receta activa tenga
     * un insumo inactivo, así que este estado no debería alcanzarse — se fuerza directo contra
     * el repositorio para probar el cinturón y tirantes de RegistrarProduccionDerivado.
     */
    public function test_rechaza_registrar_produccion_si_un_insumo_de_la_receta_quedo_inactivo(): void
    {
        $insumo = InsumoLacteo::factory()->create(['cantidad_disponible' => 100.0]);
        $receta = $this->crearRecetaConIngrediente($insumo->id);

        app(InsumoLacteoRepositorio::class)->guardar(new InsumoLacteoDominio(
            id: $insumo->id,
            nombreInsumo: $insumo->nombre_insumo,
            cantidadDisponible: $insumo->cantidad_disponible,
            unidadMedida: $insumo->unidad_medida,
            precioPorUnidad: $insumo->precio_por_unidad,
            stockMinimo: $insumo->stock_minimo,
            activo: false,
            fechaIngreso: $insumo->fecha_ingreso->toDateTimeImmutable(),
        ));

        $usuario = Usuario::factory()->create();

        $this->expectException(InsumoInactivoException::class);

        app(RegistrarProduccionDerivado::class)->ejecutar(
            lineas: [['recetaId' => $receta->id, 'cantidadUnidades' => 1]],
            codigoLote: 'LOTE-X',
            fechaProduccion: now()->toImmutable(),
            responsableId: $usuario->id,
            observaciones: null,
        );
    }

    public function test_anular_produccion_repone_el_stock_aunque_el_insumo_se_haya_dado_de_baja_despues(): void
    {
        $insumo = InsumoLacteo::factory()->create(['cantidad_disponible' => 100.0]);
        $receta = $this->crearRecetaConIngrediente($insumo->id);
        $usuario = Usuario::factory()->create();

        $produccion = app(RegistrarProduccionDerivado::class)->ejecutar(
            lineas: [['recetaId' => $receta->id, 'cantidadUnidades' => 1]],
            codigoLote: 'LOTE-Y',
            fechaProduccion: now()->toImmutable(),
            responsableId: $usuario->id,
            observaciones: null,
        );

        $this->assertSame(90.0, (float) $insumo->refresh()->cantidad_disponible);

        // La receta se discontinúa: con eso, ya se puede dar de baja el insumo.
        app(CambiarEstadoReceta::class)->ejecutar($receta->id, activa: false);
        app(DarDeBajaInsumo::class)->ejecutar($insumo->id, $usuario->id, confirmarConStock: true);
        $this->assertFalse((bool) $insumo->refresh()->activo);

        // Anular la línea histórica debe reponer el stock igual: AnularProduccionDerivado no
        // pasa por RegistrarIngresoInsumo (que sí bloquea insumos inactivos), reconstruye el
        // movimiento de Reversión directo con los repositorios.
        $detalleId = $produccion->detalle[0]->id;
        app(AnularProduccionDerivado::class)->ejecutar($produccion->id, $detalleId, now()->toImmutable());

        $this->assertSame(100.0, (float) $insumo->refresh()->cantidad_disponible);
        $this->assertTrue((bool) DetalleProduccionDerivado::findOrFail($detalleId)->anulada);
    }

    public function test_produccion_historica_sigue_mostrando_nombre_y_costo_del_insumo_tras_darlo_de_baja(): void
    {
        $insumo = InsumoLacteo::factory()->create([
            'nombre_insumo' => 'Cuajo líquido',
            'precio_por_unidad' => 4.0,
            'cantidad_disponible' => 100.0,
        ]);
        $receta = $this->crearRecetaConIngrediente($insumo->id);
        $usuario = Usuario::factory()->create();

        $produccion = app(RegistrarProduccionDerivado::class)->ejecutar(
            lineas: [['recetaId' => $receta->id, 'cantidadUnidades' => 1]],
            codigoLote: 'LOTE-Z',
            fechaProduccion: now()->toImmutable(),
            responsableId: $usuario->id,
            observaciones: null,
        );

        app(CambiarEstadoReceta::class)->ejecutar($receta->id, activa: false);
        app(DarDeBajaInsumo::class)->ejecutar($insumo->id, $usuario->id, confirmarConStock: true);

        $detalleId = $produccion->detalle[0]->id;
        $consumo = ConsumoInsumoProduccion::where('detalle_produccion_derivado_id', $detalleId)->firstOrFail();

        $this->assertSame(4.0, (float) $consumo->costo_unitario_al_momento);
        $this->assertSame('Cuajo líquido', $consumo->insumo?->nombre_insumo);
    }
}
