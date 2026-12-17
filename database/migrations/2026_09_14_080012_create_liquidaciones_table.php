<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('liquidaciones', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('proveedor_id')->constrained('proveedores')->restrictOnDelete();
            $table->date('semana_inicio'); // jueves que inicia la semana liquidada
            $table->decimal('litros_aceptados', 10, 2);
            $table->decimal('monto_bruto', 10, 2);
            $table->decimal('monto_final', 10, 2);
            $table->boolean('tiene_sancion_pendiente_de_monto');
            $table->date('fecha_pago'); // viernes siguiente al cierre de semana
            $table->boolean('generada_automaticamente');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('liquidaciones');
    }
};
