<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * EXTENSIÓN PROPUESTA (Fase 1.5, pendiente de validar con el interesado): una receta deja de
 * describir una tanda con rendimiento y pasa a describir la cantidad de cada ingrediente para
 * UNA (1) unidad del producto. Por cada ingrediente: cantidad_por_unidad = cantidad / rendimiento
 * de su receta, calculado con bcmath (nunca con el operador `/` de float) y redondeado a 4
 * decimales — decisión explícita del interesado: sin float en ningún cálculo de cantidades.
 *
 * Corre DESPUÉS de convertir_numero_lotes_a_cantidad_unidades (esa migración todavía necesita
 * leer recetas.rendimiento_cantidad para su propio backfill).
 *
 * Las producciones ya registradas NO se recalculan: su costo y sus consumos quedan congelados
 * tal como se guardaron (ver App\Domain\ProduccionDerivado) — esta migración solo toca
 * `recetas` e `ingredientes_receta`, nunca `producciones_derivado` ni `consumos_insumo_produccion`.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $recetas = DB::table('recetas')->select(['id', 'rendimiento_cantidad'])->get();

            foreach ($recetas as $receta) {
                if ($receta->rendimiento_cantidad === null || (float) $receta->rendimiento_cantidad <= 0) {
                    throw new RuntimeException("No se puede convertir la receta «{$receta->id}»: rendimiento_cantidad inválido o nulo.");
                }

                $ingredientes = DB::table('ingredientes_receta')->where('receta_id', $receta->id)->select(['id', 'cantidad'])->get();

                foreach ($ingredientes as $ingrediente) {
                    $cantidadPorUnidad = bcdiv((string) $ingrediente->cantidad, (string) $receta->rendimiento_cantidad, 4);

                    DB::table('ingredientes_receta')
                        ->where('id', $ingrediente->id)
                        ->update(['cantidad' => $cantidadPorUnidad]);
                }
            }
        });

        Schema::table('recetas', function (Blueprint $table) {
            $table->dropColumn(['rendimiento_cantidad', 'rendimiento_tamano']);
        });
    }

    public function down(): void
    {
        Schema::table('recetas', function (Blueprint $table) {
            $table->decimal('rendimiento_cantidad', 10, 2)->default(1)->after('categoria');
            $table->string('rendimiento_tamano')->default('unidad')->after('rendimiento_cantidad');
        });

        // rendimiento_cantidad queda en 1 para todas: matemáticamente consistente con las
        // cantidades por unidad ya guardadas (cantidad_actual × 1 = cantidad_actual), pero NO
        // recupera el rendimiento histórico real de cada receta — esa dimensión se descartó al
        // convertir. Si necesitas los valores originales, restaura un respaldo de la base.
    }
};
