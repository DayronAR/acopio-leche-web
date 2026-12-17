<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Campos que le faltaban a la ficha técnica de una Receta (Parte 2 del módulo de producción):
 * categoría del producto, temperatura de conservación e impuesto (%) para poder mostrar el
 * precio de venta neto y el margen real, sin impuesto, de cada unidad. `es_demostracion` marca
 * las recetas de ejemplo sembradas con RecetaDemoSeeder — nunca una receta real de la planta —
 * para que la ficha técnica y cualquier listado la señalen sin ambigüedad.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recetas', function (Blueprint $table) {
            $table->string('categoria')->after('nombre_producto');
            $table->string('temperatura_conservacion')->after('tiempo_proceso_minutos');
            $table->decimal('impuesto_porcentaje', 5, 2)->after('precio_venta_unidad');
            $table->boolean('es_demostracion')->default(false)->after('activa');
        });
    }

    public function down(): void
    {
        Schema::table('recetas', function (Blueprint $table) {
            $table->dropColumn(['categoria', 'temperatura_conservacion', 'impuesto_porcentaje', 'es_demostracion']);
        });
    }
};
