<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * EXTENSIÓN PROPUESTA (Fase 1.5, pendiente de validar con el interesado): con la receta ya sin
 * "rendimiento" (ver la migración siguiente, que corre DESPUÉS de esta a propósito — todavía
 * necesita leer recetas.rendimiento_cantidad para el backfill), `numero_lotes` de una producción
 * queda redundante con `cantidad_unidades_producidas` (antes: unidades = numero_lotes ×
 * rendimiento de la receta; de ahora en más, unidades es lo que se ingresa directo, sin
 * multiplicar). Antes de borrar la columna, se recalcula `cantidad_unidades_producidas` de cada
 * producción existente con esa misma fórmula, para no perder la cantidad real ya registrada.
 *
 * Si alguna fila no puede convertirse (receta sin rendimiento válido, numero_lotes nulo, o el
 * resultado no es un entero exacto), la migración FALLA con un mensaje claro que identifica la
 * producción — nunca asume un valor por defecto. Todo el backfill corre en una transacción antes
 * de tocar el esquema (dropColumn no es transaccional en MySQL), así que si algo falla no queda
 * ninguna fila a medio convertir ni la columna a medio borrar.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $producciones = DB::table('producciones_derivado')
                ->join('recetas', 'recetas.id', '=', 'producciones_derivado.receta_id')
                ->select([
                    'producciones_derivado.id as produccion_id',
                    'producciones_derivado.numero_lotes',
                    'recetas.rendimiento_cantidad',
                ])
                ->get();

            foreach ($producciones as $fila) {
                if ($fila->numero_lotes === null || (int) $fila->numero_lotes <= 0) {
                    throw new RuntimeException("No se puede convertir la producción «{$fila->produccion_id}»: numero_lotes inválido o nulo.");
                }

                if ($fila->rendimiento_cantidad === null || (float) $fila->rendimiento_cantidad <= 0) {
                    throw new RuntimeException("No se puede convertir la producción «{$fila->produccion_id}»: la receta no tiene un rendimiento válido.");
                }

                $cantidadExacta = bcmul((string) $fila->numero_lotes, (string) $fila->rendimiento_cantidad, 4);
                $parteEntera = bcdiv($cantidadExacta, '1', 0);

                if (bccomp($cantidadExacta, $parteEntera, 4) !== 0) {
                    throw new RuntimeException("No se puede convertir la producción «{$fila->produccion_id}»: numero_lotes ({$fila->numero_lotes}) × rendimiento ({$fila->rendimiento_cantidad}) = {$cantidadExacta}, no es un entero exacto.");
                }

                DB::table('producciones_derivado')
                    ->where('id', $fila->produccion_id)
                    ->update(['cantidad_unidades_producidas' => (int) $cantidadExacta]);
            }
        });

        Schema::table('producciones_derivado', function (Blueprint $table) {
            $table->unsignedInteger('cantidad_unidades_producidas')->change();
        });

        Schema::table('producciones_derivado', function (Blueprint $table) {
            $table->dropColumn('numero_lotes');
        });
    }

    public function down(): void
    {
        Schema::table('producciones_derivado', function (Blueprint $table) {
            $table->unsignedInteger('numero_lotes')->nullable()->after('receta_id');
        });

        // No se puede recuperar el numero_lotes histórico real (esa dimensión se perdió al
        // convertir): se deja como "1 lote = cantidad_unidades_producidas", la única suposición
        // que no inventa datos que no estaban. Si necesitas los valores originales exactos,
        // restaura un respaldo de la base en vez de confiar en este down().
        DB::table('producciones_derivado')->update([
            'numero_lotes' => DB::raw('cantidad_unidades_producidas'),
        ]);

        Schema::table('producciones_derivado', function (Blueprint $table) {
            $table->unsignedInteger('numero_lotes')->nullable(false)->change();
            $table->decimal('cantidad_unidades_producidas', 10, 2)->change();
        });
    }
};
