<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consumos_insumo_produccion', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // Sin estas filas la producción no dice nada por sí sola: van con ella.
            $table->foreignUuid('produccion_derivado_id')->constrained('producciones_derivado')->cascadeOnDelete();
            $table->foreignUuid('insumo_id')->constrained('insumos_lacteos')->restrictOnDelete();
            $table->decimal('cantidad_consumida', 10, 2);
            // Copia del precio del insumo en el momento del consumo, no una referencia viva
            // (decisión de alcance: los costos históricos no deben cambiar si el precio del
            // insumo cambia después).
            $table->decimal('costo_unitario_al_momento', 10, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consumos_insumo_produccion');
    }
};
