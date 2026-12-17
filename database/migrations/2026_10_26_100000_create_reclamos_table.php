<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reclamos del productor (docs/api-contrato.md, Fase 9): sobre una entrega (litros mal
 * registrados, calidad, otro) o sobre una liquidación (pago). Los crea el productor desde la app,
 * con el id generado en el teléfono (subida idempotente), y los resuelve el ADMINISTRADOR.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reclamos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('proveedor_id')->constrained('proveedores')->restrictOnDelete();
            $table->foreignUuid('usuario_id')->constrained('users')->restrictOnDelete();
            $table->string('tipo');
            $table->foreignUuid('entrega_id')->nullable()->constrained('entregas')->restrictOnDelete();
            $table->foreignUuid('liquidacion_id')->nullable()->constrained('liquidaciones')->restrictOnDelete();
            // Litros que tenía la entrega al reclamar (para ver qué se corrigió) y los que el
            // productor dice que entregó. Solo en reclamos de tipo LITROS.
            $table->decimal('litros_registrados', 10, 2)->nullable();
            $table->decimal('litros_reclamados', 10, 2)->nullable();
            $table->text('justificacion');
            $table->string('foto_ruta')->nullable();
            $table->timestamp('fecha');
            $table->string('estado')->default('PENDIENTE');
            $table->text('respuesta')->nullable();
            $table->foreignUuid('resuelto_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resuelto_en')->nullable();
            $table->timestamps();

            $table->index(['estado', 'fecha']);
            $table->index(['proveedor_id', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reclamos');
    }
};
