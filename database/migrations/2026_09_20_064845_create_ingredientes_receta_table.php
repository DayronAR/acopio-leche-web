<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ingredientes_receta', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // Cada guardado de receta reemplaza todos sus ingredientes (mismo patrón que
            // rutas_acopio/paradas_ruta), así que no hay riesgo de dejar filas huérfanas.
            $table->foreignUuid('receta_id')->constrained('recetas')->restrictOnDelete();
            $table->foreignUuid('insumo_id')->constrained('insumos_lacteos')->restrictOnDelete();
            $table->decimal('cantidad', 10, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ingredientes_receta');
    }
};
