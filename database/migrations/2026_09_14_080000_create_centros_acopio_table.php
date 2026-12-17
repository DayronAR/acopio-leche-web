<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('centros_acopio', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nombre');
            $table->string('ubicacion');
            $table->decimal('capacidad_litros_dia', 10, 2);
            $table->boolean('activo')->default(true);
            $table->decimal('capacidad_tanque_litros', 10, 2);
            $table->string('tipo_centro')->default('CENTRO_SECTOR');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('centros_acopio');
    }
};
