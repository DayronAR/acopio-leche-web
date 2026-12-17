<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Un plan es intención de producir (Parte 3 del módulo de producción): NO descuenta stock ni
 * congela costo, a diferencia de producciones_derivado. Solo se borra nunca — se cancela
 * (estado), igual que el resto de bajas lógicas del dominio.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planes_produccion', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('receta_id')->constrained('recetas')->restrictOnDelete();
            $table->unsignedInteger('numero_lotes');
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->string('prioridad');
            $table->string('estado');
            $table->foreignUuid('responsable_id')->constrained('users')->restrictOnDelete();
            $table->string('notas')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planes_produccion');
    }
};
