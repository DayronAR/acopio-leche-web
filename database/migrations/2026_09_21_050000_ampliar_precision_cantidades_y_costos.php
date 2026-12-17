<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * EXTENSIÓN PROPUESTA (Fase 1.5, pendiente de validar con el interesado): a partir de aquí una
 * receta describe cantidades POR UNIDAD (ver la migración siguiente), que suelen ser mucho más
 * chicas que las de una tanda (ej. 0.5 g de cuajo en vez de 5 g) — decimal(10,2) las truncaría a
 * 2 decimales y perdería precisión real. Se amplía a decimal(12,4) en todo lo que participa de
 * la cadena cantidad-por-unidad × unidades-a-producir → consumo → costo congelado, para que esa
 * multiplicación nunca pierda precisión al guardarse. `producciones_derivado.cantidad_unidades_producidas`
 * NO se toca aquí: pasa a ser un entero puro (ver la migración de numero_lotes), no necesita más
 * decimales.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('insumos_lacteos', function (Blueprint $table) {
            $table->decimal('cantidad_disponible', 14, 4)->change();
            $table->decimal('stock_minimo', 14, 4)->change();
            $table->decimal('precio_por_unidad', 14, 4)->change();
        });

        Schema::table('ingredientes_receta', function (Blueprint $table) {
            $table->decimal('cantidad', 14, 4)->change();
        });

        Schema::table('movimientos_insumo', function (Blueprint $table) {
            $table->decimal('cantidad', 14, 4)->change();
            $table->decimal('precio_unitario', 14, 4)->nullable()->change();
        });

        Schema::table('consumos_insumo_produccion', function (Blueprint $table) {
            $table->decimal('cantidad_consumida', 14, 4)->change();
            $table->decimal('costo_unitario_al_momento', 14, 4)->change();
        });
    }

    public function down(): void
    {
        Schema::table('consumos_insumo_produccion', function (Blueprint $table) {
            $table->decimal('cantidad_consumida', 10, 2)->change();
            $table->decimal('costo_unitario_al_momento', 10, 2)->change();
        });

        Schema::table('movimientos_insumo', function (Blueprint $table) {
            $table->decimal('cantidad', 10, 2)->change();
            $table->decimal('precio_unitario', 10, 2)->nullable()->change();
        });

        Schema::table('ingredientes_receta', function (Blueprint $table) {
            $table->decimal('cantidad', 10, 2)->change();
        });

        Schema::table('insumos_lacteos', function (Blueprint $table) {
            $table->decimal('cantidad_disponible', 10, 2)->change();
            $table->decimal('stock_minimo', 10, 2)->change();
            $table->decimal('precio_por_unidad', 10, 2)->change();
        });
    }
};
