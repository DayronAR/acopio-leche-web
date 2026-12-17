<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Producción de derivados pasa de "una receta por producción" a "una producción del día con
 * varias recetas": la cabecera `producciones_derivado` pierde receta_id/cantidad_unidades_
 * producidas/costo_total/anulada (se mueven a la nueva `detalle_produccion_derivado`, una fila
 * por receta) y gana `observaciones`. `consumos_insumo_produccion` pasa a colgar de la fila de
 * detalle (no de la producción) porque la anulación ahora es receta por receta: sin esto, anular
 * una sola receta no sabría qué consumos revertir sin tocar los de las demás.
 *
 * Único (produccion_derivado_id, receta_id) en el detalle: refuerza a nivel de base de datos que
 * una producción no repita la misma receta (RegistrarProduccionDerivado ya lo valida, esto es
 * defensa en profundidad, mismo patrón que el índice único de acopiador-ruta vigente).
 *
 * Migra los datos existentes: cada producción de hoy tiene exactamente una receta, así que se
 * convierte 1 a 1 en una fila de detalle, y sus consumos se re-vinculan a esa fila. Se verifica
 * que ningún consumo quede sin vincular antes de continuar — si algo no encaja, la migración se
 * detiene en vez de dejar datos a medio migrar.
 *
 * `movimientos_insumo.produccion_derivado_id` también se re-vincula a la línea: esa columna solo
 * la usan los tipos CONSUMO/REVERSION (ver MovimientoInsumoRepositorioEloquent), y con la
 * anulación ahora receta por receta, revertir una sola línea necesita poder distinguir sus
 * movimientos de los de las demás líneas de la misma producción — igual que con
 * consumos_insumo_produccion.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detalle_produccion_derivado', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('produccion_derivado_id')->constrained('producciones_derivado')->cascadeOnDelete();
            $table->foreignUuid('receta_id')->constrained('recetas')->restrictOnDelete();
            $table->unsignedInteger('cantidad_unidades_producidas');
            $table->decimal('costo_total', 10, 2);
            $table->boolean('anulada')->default(false);
            $table->timestamps();

            $table->unique(['produccion_derivado_id', 'receta_id'], 'detalle_produccion_receta_unique');
        });

        // Sin constrained(): el nombre de FK que autogenera («consumos_insumo_produccion_
        // detalle_produccion_derivado_id_foreign», 68 caracteres) supera el límite de 64 de
        // MySQL — SQLite lo tolera, por eso el problema no aparecía en los tests. Se nombra a
        // mano, corto.
        Schema::table('consumos_insumo_produccion', function (Blueprint $table) {
            $table->uuid('detalle_produccion_derivado_id')->nullable()->after('id');
        });

        Schema::table('consumos_insumo_produccion', function (Blueprint $table) {
            $table->foreign('detalle_produccion_derivado_id', 'consumos_insumo_detalle_produccion_fk')
                ->references('id')->on('detalle_produccion_derivado')
                ->cascadeOnDelete();
        });

        Schema::table('movimientos_insumo', function (Blueprint $table) {
            $table->foreignUuid('detalle_produccion_derivado_id')->nullable()
                ->after('produccion_derivado_id')->constrained('detalle_produccion_derivado')->nullOnDelete();
        });

        // Todo el backfill en un solo loop en PHP, no con Query Builder ->join()->update(): un
        // UPDATE con JOIN es sintaxis de MySQL que SQLite no soporta (el problema no aparecía en
        // los tests, que corren en SQLite, hasta que se probó contra MySQL de verdad).
        foreach (DB::table('producciones_derivado')->get() as $produccion) {
            $detalleId = (string) Str::uuid();

            DB::table('detalle_produccion_derivado')->insert([
                'id' => $detalleId,
                'produccion_derivado_id' => $produccion->id,
                'receta_id' => $produccion->receta_id,
                'cantidad_unidades_producidas' => $produccion->cantidad_unidades_producidas,
                'costo_total' => $produccion->costo_total,
                'anulada' => $produccion->anulada,
                'created_at' => $produccion->created_at,
                'updated_at' => $produccion->updated_at,
            ]);

            DB::table('consumos_insumo_produccion')
                ->where('produccion_derivado_id', $produccion->id)
                ->update(['detalle_produccion_derivado_id' => $detalleId]);

            DB::table('movimientos_insumo')
                ->where('produccion_derivado_id', $produccion->id)
                ->whereIn('tipo', ['CONSUMO', 'REVERSION'])
                ->update(['detalle_produccion_derivado_id' => $detalleId]);
        }

        $sinVincular = DB::table('consumos_insumo_produccion')->whereNull('detalle_produccion_derivado_id')->count();

        if ($sinVincular > 0) {
            throw new RuntimeException("Migración detenida: {$sinVincular} consumo(s) de insumo sin fila de detalle asociada — revisa manualmente antes de reintentar.");
        }

        $movimientosSinVincular = DB::table('movimientos_insumo')
            ->whereIn('tipo', ['CONSUMO', 'REVERSION'])
            ->whereNull('detalle_produccion_derivado_id')
            ->count();

        if ($movimientosSinVincular > 0) {
            throw new RuntimeException("Migración detenida: {$movimientosSinVincular} movimiento(s) de insumo (CONSUMO/REVERSION) sin fila de detalle asociada — revisa manualmente antes de reintentar.");
        }

        Schema::table('consumos_insumo_produccion', function (Blueprint $table) {
            $table->dropForeign(['produccion_derivado_id']);
            $table->dropColumn('produccion_derivado_id');
        });

        Schema::table('movimientos_insumo', function (Blueprint $table) {
            $table->dropForeign(['produccion_derivado_id']);
            $table->dropColumn('produccion_derivado_id');
        });

        Schema::table('producciones_derivado', function (Blueprint $table) {
            $table->dropForeign(['receta_id']);
            $table->dropColumn(['receta_id', 'cantidad_unidades_producidas', 'costo_total', 'anulada']);
            $table->text('observaciones')->nullable();
        });
    }

    public function down(): void
    {
        // No reconstruye datos: colapsar un detalle multi-receta de vuelta a una sola fila de
        // cabecera es ambiguo (cuál receta gana) — solo restaura la forma del esquema, para un
        // migrate:rollback en desarrollo, no para revertir producción con datos reales.
        Schema::table('producciones_derivado', function (Blueprint $table) {
            $table->dropColumn('observaciones');
            $table->foreignUuid('receta_id')->nullable()->constrained('recetas')->restrictOnDelete();
            $table->unsignedInteger('cantidad_unidades_producidas')->nullable();
            $table->decimal('costo_total', 10, 2)->nullable();
            $table->boolean('anulada')->default(false);
        });

        Schema::table('consumos_insumo_produccion', function (Blueprint $table) {
            $table->foreignUuid('produccion_derivado_id')->nullable()->constrained('producciones_derivado')->cascadeOnDelete();
        });

        Schema::table('movimientos_insumo', function (Blueprint $table) {
            $table->foreignUuid('produccion_derivado_id')->nullable()->constrained('producciones_derivado')->cascadeOnDelete();
        });

        // Simétrico con el up(): hay que soltar estas FK antes de poder dropear la tabla que
        // referencian, si no MySQL rechaza el drop. dropForeign() por nombre no funciona en
        // SQLite ("This database driver does not support dropping foreign keys by name" — ahí
        // el drop se resuelve por columna, reconstruyendo la tabla) y dropForeign() por columna
        // no funciona en MySQL para esta FK (calcularía el nombre por convención, de 68
        // caracteres — el mismo problema que obligó a nombrarla corto a mano en el up()). Cada
        // motor necesita la forma que sí soporta.
        Schema::table('consumos_insumo_produccion', function (Blueprint $table) {
            if (DB::connection()->getDriverName() === 'sqlite') {
                $table->dropForeign(['detalle_produccion_derivado_id']);
            } else {
                $table->dropForeign('consumos_insumo_detalle_produccion_fk');
            }

            $table->dropColumn('detalle_produccion_derivado_id');
        });

        Schema::table('movimientos_insumo', function (Blueprint $table) {
            $table->dropForeign(['detalle_produccion_derivado_id']);
            $table->dropColumn('detalle_produccion_derivado_id');
        });

        Schema::dropIfExists('detalle_produccion_derivado');
    }
};
