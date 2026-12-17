<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Convierte el catálogo simple de insumos en control de inventario real (Fase 5 ampliada):
 * `cantidad` pasa a significar "stock disponible" (se renombra para no confundirla con la
 * cantidad que pide una receta o la que consume una producción), y se suma el precio vigente,
 * el mínimo que dispara la alerta de stock bajo y la baja lógica.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('insumos_lacteos', function (Blueprint $table) {
            $table->renameColumn('cantidad', 'cantidad_disponible');
        });

        Schema::table('insumos_lacteos', function (Blueprint $table) {
            $table->decimal('precio_por_unidad', 10, 2)->after('unidad_medida');
            $table->decimal('stock_minimo', 10, 2)->default(0)->after('precio_por_unidad');
            $table->boolean('activo')->default(true)->after('stock_minimo');
        });
    }

    public function down(): void
    {
        Schema::table('insumos_lacteos', function (Blueprint $table) {
            $table->dropColumn(['precio_por_unidad', 'stock_minimo', 'activo']);
        });

        Schema::table('insumos_lacteos', function (Blueprint $table) {
            $table->renameColumn('cantidad_disponible', 'cantidad');
        });
    }
};
