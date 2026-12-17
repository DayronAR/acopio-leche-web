<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * De aquí en adelante toda producción se registra a partir de una Receta (con control de stock
 * y costeo, Fase 5 ampliada) en vez de un `tipo_producto` de texto libre sin control alguno.
 *
 * Este equipo tenía UN registro de prueba en `producciones_derivado` (de cuando existía el CRUD
 * simple, sin receta asociada — decisión de alcance confirmada con el interesado: se descarta,
 * no se migra a una receta inventada, porque era un dato de prueba y no un caso real que hubiera
 * que preservar). Por eso el orden aquí importa: se borra ANTES de exigir `receta_id` NOT NULL,
 * para no dejar una fila que ninguna receta real describe.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('producciones_derivado')->delete();

        Schema::table('producciones_derivado', function (Blueprint $table) {
            $table->dropColumn('tipo_producto');
            $table->renameColumn('cantidad_unidades', 'cantidad_unidades_producidas');
        });

        Schema::table('producciones_derivado', function (Blueprint $table) {
            $table->foreignUuid('receta_id')->after('id')->constrained('recetas')->restrictOnDelete();
            $table->unsignedInteger('numero_lotes')->after('receta_id');
            $table->decimal('costo_total', 10, 2)->after('cantidad_unidades_producidas');
            // Baja lógica: anular conserva la fila y sus consumos, solo repone el stock
            // (AnularProduccionDerivado, con movimientos de Reversión — nunca se borra el
            // Consumo original, ver create_movimientos_insumo_table).
            $table->boolean('anulada')->default(false)->after('costo_total');
        });
    }

    public function down(): void
    {
        Schema::table('producciones_derivado', function (Blueprint $table) {
            $table->dropConstrainedForeignId('receta_id');
            $table->dropColumn(['numero_lotes', 'costo_total', 'anulada']);
        });

        Schema::table('producciones_derivado', function (Blueprint $table) {
            $table->renameColumn('cantidad_unidades_producidas', 'cantidad_unidades');
            $table->string('tipo_producto')->after('id');
        });
    }
};
