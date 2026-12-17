<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recetas', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nombre_producto');
            $table->decimal('rendimiento_cantidad', 10, 2);
            $table->string('rendimiento_tamano');
            $table->unsignedInteger('tiempo_preparacion_minutos');
            $table->unsignedInteger('tiempo_proceso_minutos');
            $table->decimal('precio_venta_unidad', 10, 2);
            // Baja lógica: una receta ya usada en producciones no se elimina, se desactiva.
            $table->boolean('activa')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recetas');
    }
};
