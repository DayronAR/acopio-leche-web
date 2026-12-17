<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Se elimina el módulo "Proveedor de insumos" por completo. Verificado antes de esta migración:
 * la tabla está vacía (0 filas) en desarrollo, y ya nada la referencia (ver migración
 * drop_proveedor_insumo_de_compras_table, que se ejecuta antes que esta).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('proveedores_insumo');
    }

    public function down(): void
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
};
