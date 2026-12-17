<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('precios_temporada', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nombre_temporada');
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->decimal('precio_por_litro', 8, 3);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('precios_temporada');
    }
};
