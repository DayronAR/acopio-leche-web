<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La regla pasó a ser POR DÍA (un acopiador, una ruta por fecha; ver GuardarRutaAcopio): el
 * índice único "un acopiador con una sola ruta EN_CURSO a la vez" impediría darle la ruta de
 * mañana mientras la de hoy no se cierre. Se quita en sus dos variantes (MySQL y MariaDB, ver
 * add_acopiador_vigente_unico_a_rutas_acopio_table); la regla nueva la valida el caso de uso.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('rutas_acopio', 'vigente_marker')) {
            // En MariaDB la llave foránea de acopiador_id usa ese índice compuesto como su índice
            // (error 1553 al quitarlo): primero se le da uno propio y recién ahí se quita el viejo.
            if (! Schema::hasIndex('rutas_acopio', 'rutas_acopio_acopiador_id_index')) {
                Schema::table('rutas_acopio', function (Blueprint $table) {
                    $table->index('acopiador_id', 'rutas_acopio_acopiador_id_index');
                });
            }
            Schema::table('rutas_acopio', function (Blueprint $table) {
                $table->dropUnique('rutas_acopio_acopiador_vigente_unique');
            });
            Schema::table('rutas_acopio', function (Blueprint $table) {
                $table->dropColumn('vigente_marker');
            });
        }

        if (Schema::hasColumn('rutas_acopio', 'acopiador_id_vigente')) {
            if (! Schema::hasIndex('rutas_acopio', 'rutas_acopio_acopiador_id_index') && ! Schema::hasIndex('rutas_acopio', ['acopiador_id'])) {
                Schema::table('rutas_acopio', function (Blueprint $table) {
                    $table->index('acopiador_id', 'rutas_acopio_acopiador_id_index');
                });
            }
            Schema::table('rutas_acopio', function (Blueprint $table) {
                $table->dropUnique(['acopiador_id_vigente']);
            });
            Schema::table('rutas_acopio', function (Blueprint $table) {
                $table->dropColumn('acopiador_id_vigente');
            });
        }
    }

    public function down(): void
    {
        // Sin vuelta atrás: con datos de la regla por día podrían existir dos rutas en curso del
        // mismo acopiador y el índice no se podría volver a crear.
    }
};
