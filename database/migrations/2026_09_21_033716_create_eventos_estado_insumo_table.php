<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Auditoría (Fase 6) de baja/reactivación de un insumo: a diferencia de precios_temporada o
 * entregas (una sola columna "quién/cuándo" con el último cambio), acá se guarda un evento por
 * cada baja y cada reactivación — un insumo puede darse de baja y reactivarse varias veces y se
 * quiere el historial completo, no solo el último. Append-only, nunca se edita ni se borra.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eventos_estado_insumo', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('insumo_id')->constrained('insumos_lacteos')->restrictOnDelete();
            $table->string('tipo'); // TipoEventoInsumo::BAJA | ::REACTIVACION
            $table->foreignUuid('usuario_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('fecha');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eventos_estado_insumo');
    }
};
