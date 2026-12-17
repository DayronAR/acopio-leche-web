<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entregas', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('proveedor_id')->constrained('proveedores')->restrictOnDelete();
            $table->foreignUuid('acopiador_id')->nullable()->constrained('acopiadores')->nullOnDelete();
            $table->foreignUuid('centro_acopio_id')->constrained('centros_acopio')->restrictOnDelete();
            $table->date('fecha');
            $table->string('turno');
            $table->decimal('volumen_litros', 10, 2);
            // EXTENSIÓN PROPUESTA — pendiente de validar con el interesado
            $table->unsignedInteger('cantidad_porongos');
            // EXTENSIÓN PROPUESTA — pendiente de validar con el interesado (RF-21, conciliación campo-planta)
            $table->decimal('volumen_planta_litros', 10, 2)->nullable();

            // EstadoEntrega (jerarquía cerrada) aplanada con discriminador, igual que hace
            // SQLDelight en la app móvil. Solo las columnas del caso activo están pobladas.
            $table->string('estado_tipo');
            $table->string('estado_motivo_rechazo')->nullable(); // Rechazada.motivo (MotivoRechazo)
            $table->string('estado_motivo_no_recogida')->nullable(); // NoRecogida.motivo (texto libre)
            $table->string('estado_transportista_id')->nullable(); // EnTransitoAPlanta.transportistaId
            $table->timestamp('estado_hora_salida')->nullable(); // EnTransitoAPlanta.horaSalida
            // Liquidada.liquidacionId: referencia sin FK física porque la tabla liquidaciones
            // se crea después en el orden de migraciones (evita dependencia circular).
            $table->uuid('estado_liquidacion_id')->nullable();
            $table->string('estado_cancelacion_motivo')->nullable(); // Cancelada.motivo
            $table->foreignUuid('estado_cancelacion_por')->nullable()->constrained('users')->nullOnDelete(); // Cancelada.canceladaPor
            $table->timestamp('estado_cancelacion_fecha_hora')->nullable(); // Cancelada.fechaHora

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entregas');
    }
};
