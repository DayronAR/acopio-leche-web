<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analisis_calidad', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('entrega_id')->constrained('entregas')->restrictOnDelete();
            $table->foreignUuid('tecnico_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('fecha');
            // EXTENSIÓN PROPUESTA — pendiente de validar con el interesado
            $table->string('criterio_seleccion')->default('ALEATORIO');
            $table->string('origen_dato')->default('INGRESO_MANUAL');
            $table->boolean('firma_productor_presente')->default(true);

            // ResultadoAnalisis (jerarquía cerrada) aplanada con discriminador.
            $table->string('resultado_tipo');
            // Normal: densidad/acidez/grasa son Parte A confirmada; proteina/lactosa/
            // temperatura/ph son extensión propuesta pendiente de validar.
            $table->decimal('resultado_densidad', 10, 3)->nullable();
            $table->decimal('resultado_acidez', 10, 3)->nullable();
            $table->decimal('resultado_grasa', 10, 3)->nullable();
            $table->decimal('resultado_proteina', 10, 3)->nullable();
            $table->decimal('resultado_lactosa', 10, 3)->nullable();
            $table->decimal('resultado_temperatura', 10, 3)->nullable();
            $table->decimal('resultado_ph', 10, 3)->nullable();
            // FueraDeRango
            $table->string('resultado_motivo')->nullable(); // MotivoRechazo
            $table->decimal('resultado_valor_medido', 10, 3)->nullable();
            $table->decimal('resultado_rango_min', 10, 3)->nullable();
            $table->decimal('resultado_rango_max', 10, 3)->nullable();
            // Adulterada
            $table->string('resultado_indicio')->nullable();
            $table->decimal('resultado_porcentaje_agua', 5, 2)->nullable(); // extensión pendiente de validar

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analisis_calidad');
    }
};
