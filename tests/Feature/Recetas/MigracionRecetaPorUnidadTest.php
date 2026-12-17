<?php

declare(strict_types=1);

namespace Tests\Feature\Recetas;

use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Prueba la lógica de conversión de datos de las migraciones de la Fase 1.5 directamente
 * (no solo que corran sin error): resucita a mano las columnas que esas migraciones ya borraron
 * durante el RefreshDatabase de este test, inserta una fila "vieja" con datos crudos, y vuelve a
 * invocar el up() real de la migración sobre esos datos — así se prueba la fórmula de conversión
 * en sí, no solo el esquema resultante.
 */
class MigracionRecetaPorUnidadTest extends TestCase
{
    use RefreshDatabase;

    public function test_convierte_una_receta_de_rendimiento_10_a_cantidades_por_unidad(): void
    {
        Schema::table('recetas', function (Blueprint $table) {
            $table->decimal('rendimiento_cantidad', 10, 2)->nullable();
            $table->string('rendimiento_tamano')->nullable();
        });

        $insumo = InsumoLacteo::factory()->create();
        $recetaId = (string) Str::uuid();

        DB::table('recetas')->insert([
            'id' => $recetaId,
            'nombre_producto' => 'Receta vieja',
            'categoria' => 'QUESO',
            'rendimiento_cantidad' => 10,
            'rendimiento_tamano' => '250 g',
            'tiempo_preparacion_minutos' => 10,
            'tiempo_proceso_minutos' => 10,
            'temperatura_conservacion' => '2-6',
            'activa' => true,
            'es_demostracion' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $ingredienteId = (string) Str::uuid();
        DB::table('ingredientes_receta')->insert([
            'id' => $ingredienteId,
            'receta_id' => $recetaId,
            'insumo_id' => $insumo->id,
            'cantidad' => 25,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migracion = require database_path('migrations/2026_09_21_050002_convertir_recetas_a_costo_por_unidad.php');
        $migracion->up();

        $cantidadConvertida = DB::table('ingredientes_receta')->where('id', $ingredienteId)->value('cantidad');
        $this->assertSame(2.5, (float) $cantidadConvertida);
        $this->assertFalse(Schema::hasColumn('recetas', 'rendimiento_cantidad'));
        $this->assertFalse(Schema::hasColumn('recetas', 'rendimiento_tamano'));
    }

    public function test_convierte_numero_lotes_a_cantidad_unidades_y_conserva_el_costo_guardado(): void
    {
        Schema::table('recetas', function (Blueprint $table) {
            $table->decimal('rendimiento_cantidad', 10, 2)->nullable();
        });

        // receta_id/cantidad_unidades_producidas/costo_total/anulada también se resucitan:
        // 2026_09_23_100008_producciones_derivado_con_varias_recetas (posterior a esta migración
        // en el historial) las movió a detalle_produccion_derivado, pero la migración bajo
        // prueba todavía las necesita — su JOIN con recetas y su UPDATE leen y escriben estas
        // columnas tal como existían en su propio momento histórico.
        Schema::table('producciones_derivado', function (Blueprint $table) {
            $table->uuid('receta_id')->nullable();
            $table->unsignedInteger('numero_lotes')->nullable();
            $table->decimal('cantidad_unidades_producidas', 10, 2)->nullable();
            $table->decimal('costo_total', 10, 2)->nullable();
            $table->boolean('anulada')->default(false);
        });

        $usuario = Usuario::factory()->create();
        $recetaId = (string) Str::uuid();

        DB::table('recetas')->insert([
            'id' => $recetaId,
            'nombre_producto' => 'Receta vieja',
            'categoria' => 'QUESO',
            'rendimiento_cantidad' => 10,
            'tiempo_preparacion_minutos' => 10,
            'tiempo_proceso_minutos' => 10,
            'temperatura_conservacion' => '2-6',
            'activa' => true,
            'es_demostracion' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $produccionId = (string) Str::uuid();
        DB::table('producciones_derivado')->insert([
            'id' => $produccionId,
            'receta_id' => $recetaId,
            'codigo_lote' => 'LOTE-VIEJO',
            'numero_lotes' => 3,
            'cantidad_unidades_producidas' => 30,
            'costo_total' => 123.45,
            'anulada' => false,
            'fecha_produccion' => now()->format('Y-m-d'),
            'responsable_id' => $usuario->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migracion = require database_path('migrations/2026_09_21_050001_convertir_numero_lotes_a_cantidad_unidades.php');
        $migracion->up();

        $fila = DB::table('producciones_derivado')->where('id', $produccionId)->first();
        $this->assertSame(30, (int) $fila->cantidad_unidades_producidas);
        $this->assertSame(123.45, (float) $fila->costo_total);
        $this->assertFalse(Schema::hasColumn('producciones_derivado', 'numero_lotes'));
    }

    public function test_la_migracion_de_numero_lotes_falla_si_la_receta_no_tiene_rendimiento_valido(): void
    {
        Schema::table('recetas', function (Blueprint $table) {
            $table->decimal('rendimiento_cantidad', 10, 2)->nullable();
        });

        // receta_id/cantidad_unidades_producidas/costo_total/anulada también se resucitan: ver
        // el mismo comentario en el test anterior.
        Schema::table('producciones_derivado', function (Blueprint $table) {
            $table->uuid('receta_id')->nullable();
            $table->unsignedInteger('numero_lotes')->nullable();
            $table->decimal('cantidad_unidades_producidas', 10, 2)->nullable();
            $table->decimal('costo_total', 10, 2)->nullable();
            $table->boolean('anulada')->default(false);
        });

        $usuario = Usuario::factory()->create();
        $recetaId = (string) Str::uuid();

        DB::table('recetas')->insert([
            'id' => $recetaId,
            'nombre_producto' => 'Receta sin rendimiento',
            'categoria' => 'QUESO',
            'rendimiento_cantidad' => null,
            'tiempo_preparacion_minutos' => 10,
            'tiempo_proceso_minutos' => 10,
            'temperatura_conservacion' => '2-6',
            'activa' => true,
            'es_demostracion' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('producciones_derivado')->insert([
            'id' => (string) Str::uuid(),
            'receta_id' => $recetaId,
            'codigo_lote' => 'LOTE-INVALIDO',
            'numero_lotes' => 3,
            'cantidad_unidades_producidas' => 30,
            'costo_total' => 10,
            'anulada' => false,
            'fecha_produccion' => now()->format('Y-m-d'),
            'responsable_id' => $usuario->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migracion = require database_path('migrations/2026_09_21_050001_convertir_numero_lotes_a_cantidad_unidades.php');

        $this->expectException(\RuntimeException::class);

        $migracion->up();
    }
}
