<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): quien vende insumos a la
 * planta (ver App\Domain\ProveedorInsumo) — nombre distinto de `proveedores` a propósito: esa
 * tabla es el productor de leche que entrega al acopio, un concepto de negocio distinto.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proveedores_insumo', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('razon_social');
            $table->string('tipo_documento');
            $table->string('numero_documento');
            $table->string('contacto')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proveedores_insumo');
    }
};
