<?php

declare(strict_types=1);

namespace Tests\Feature\ProduccionDerivados;

use App\Application\Recetas\GuardarReceta;
use App\Domain\Enums\CategoriaProductoDerivado;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Prueba la lógica de conversión de datos de 2026_09_23_100008_producciones_derivado_con_varias_
 * recetas directamente (no solo que corra sin error, como ya hace el RefreshDatabase de cada
 * test): usa el down() de la propia migración para volver al esquema "una receta por producción",
 * inserta una producción vieja con datos crudos, y vuelve a invocar el up() real sobre esos datos
 * — así se prueba la fórmula de conversión en sí, no solo el esquema resultante.
 *
 * Corre en su propia conexión SQLite en memoria, separada de la base compartida del resto de la
 * suite (sin RefreshDatabase): down()/up() aquí son operaciones DDL de reconstrucción de tabla
 * (agregar/quitar foreign keys), y SQLite no las ejecuta de forma fiable dentro de una
 * transacción — `PRAGMA foreign_keys` es un no-op mientras hay una transacción abierta, que es
 * justo el envoltorio que usa RefreshDatabase para aislar cada test. Con conexión propia no hay
 * transacción ambiente que lo rompa, y tampoco hay limpieza que hacer: se descarta entera al
 * terminar.
 */
class MigracionVariasRecetasTest extends TestCase
{
    public function test_convierte_una_produccion_existente_de_una_receta_en_una_linea_de_detalle_sin_perder_datos(): void
    {
        $conexionOriginal = config('database.default');

        config(['database.connections.migracion_100008_test' => array_merge(
            config('database.connections.sqlite'),
            ['database' => ':memory:'],
        )]);
        config(['database.default' => 'migracion_100008_test']);

        try {
            Artisan::call('migrate:fresh', ['--force' => true]);

            $insumo = InsumoLacteo::factory()->create(['cantidad_disponible' => 100.0]);
            $receta = app(GuardarReceta::class)->ejecutar(
                id: null,
                nombreProducto: 'Queso viejo',
                categoria: CategoriaProductoDerivado::QUESO,
                tiempoPreparacionMinutos: 30,
                tiempoProcesoMinutos: 60,
                temperaturaConservacion: '2-6 °C',
                ingredientes: [['insumoId' => $insumo->id, 'cantidad' => 5.0]],
            );
            $usuario = Usuario::factory()->create();

            $migracion = require database_path('migrations/2026_09_23_100008_producciones_derivado_con_varias_recetas.php');
            $migracion->down();

            $produccionId = (string) Str::uuid();
            DB::table('producciones_derivado')->insert([
                'id' => $produccionId,
                'receta_id' => $receta->id,
                'codigo_lote' => 'LOTE-VIEJO',
                'cantidad_unidades_producidas' => 30,
                'costo_total' => 123.45,
                'anulada' => false,
                'fecha_produccion' => now()->format('Y-m-d'),
                'responsable_id' => $usuario->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $consumoId = (string) Str::uuid();
            DB::table('consumos_insumo_produccion')->insert([
                'id' => $consumoId,
                'produccion_derivado_id' => $produccionId,
                'insumo_id' => $insumo->id,
                'cantidad_consumida' => 150,
                'costo_unitario_al_momento' => 0.823,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $movimientoConsumoId = (string) Str::uuid();
            $movimientoReversionId = (string) Str::uuid();
            DB::table('movimientos_insumo')->insert([
                [
                    'id' => $movimientoConsumoId,
                    'insumo_id' => $insumo->id,
                    'tipo' => 'CONSUMO',
                    'cantidad' => 150,
                    'produccion_derivado_id' => $produccionId,
                    'fecha' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'id' => $movimientoReversionId,
                    'insumo_id' => $insumo->id,
                    'tipo' => 'REVERSION',
                    'cantidad' => 150,
                    'produccion_derivado_id' => $produccionId,
                    'fecha' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);

            $migracion->up();

            $detalle = DB::table('detalle_produccion_derivado')->where('produccion_derivado_id', $produccionId)->first();

            $this->assertNotNull($detalle, 'La producción vieja debe convertirse en exactamente una línea de detalle.');
            $this->assertSame($receta->id, $detalle->receta_id);
            $this->assertSame(30, (int) $detalle->cantidad_unidades_producidas);
            $this->assertSame(123.45, (float) $detalle->costo_total);
            $this->assertFalse((bool) $detalle->anulada);

            $this->assertSame(
                $detalle->id,
                DB::table('consumos_insumo_produccion')->where('id', $consumoId)->value('detalle_produccion_derivado_id'),
            );
            $this->assertSame(
                $detalle->id,
                DB::table('movimientos_insumo')->where('id', $movimientoConsumoId)->value('detalle_produccion_derivado_id'),
            );
            $this->assertSame(
                $detalle->id,
                DB::table('movimientos_insumo')->where('id', $movimientoReversionId)->value('detalle_produccion_derivado_id'),
            );

            $this->assertFalse(Schema::hasColumn('producciones_derivado', 'receta_id'));
            $this->assertFalse(Schema::hasColumn('producciones_derivado', 'cantidad_unidades_producidas'));
            $this->assertFalse(Schema::hasColumn('producciones_derivado', 'costo_total'));
            $this->assertFalse(Schema::hasColumn('producciones_derivado', 'anulada'));
        } finally {
            config(['database.default' => $conexionOriginal]);
            DB::purge('migracion_100008_test');
        }
    }
}
