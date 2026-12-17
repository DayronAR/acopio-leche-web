<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sanciones_aplicadas', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('proveedor_id')->constrained('proveedores')->restrictOnDelete();
            $table->date('fecha');

            // SancionAplicada (jerarquía cerrada) aplanada con discriminador.
            $table->string('tipo'); // REDUCCION_PRECIO_SEMANAL | RETIRO_POR_ADULTERACION
            $table->date('semana_inicio')->nullable(); // ReduccionPrecioSemanal
            $table->decimal('monto_multa', 10, 2)->nullable(); // RetiroPorAdulteracion

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sanciones_aplicadas');
    }
};
