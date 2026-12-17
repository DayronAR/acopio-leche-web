<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paradas_ruta', function (Blueprint $table) {
            // id y ruta_acopio_id son detalle técnico de persistencia: en Kotlin ParadaRuta
            // vive embebida en RutaAcopio.paradas (lista), sin id propio.
            $table->uuid('id')->primary();
            $table->foreignUuid('ruta_acopio_id')->constrained('rutas_acopio')->cascadeOnDelete();
            $table->unsignedInteger('orden');
            $table->foreignUuid('proveedor_id')->constrained('proveedores')->restrictOnDelete();
            $table->string('estado_parada')->default('PENDIENTE');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paradas_ruta');
    }
};
