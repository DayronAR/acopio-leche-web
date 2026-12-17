<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insumos_lacteos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nombre_insumo');
            $table->decimal('cantidad', 10, 2);
            $table->string('unidad_medida');
            $table->date('fecha_ingreso');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insumos_lacteos');
    }
};
