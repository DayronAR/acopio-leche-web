<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proveedores', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nombre');
            $table->string('documento');
            $table->string('telefono');
            $table->string('sector');
            $table->boolean('entrega_directa_en_planta');
            // EXTENSIÓN PROPUESTA — pendiente de validar con el interesado
            $table->unsignedInteger('numero_vacas');
            $table->string('calificacion');
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proveedores');
    }
};
