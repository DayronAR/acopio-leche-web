<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rutas_acopio', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nombre');
            $table->foreignUuid('acopiador_id')->constrained('acopiadores')->restrictOnDelete();
            $table->foreignUuid('centro_sector_id')->constrained('centros_acopio')->restrictOnDelete();
            $table->date('fecha');
            $table->string('estado')->default('EN_CURSO');
            $table->decimal('volumen_descargado_litros', 10, 2)->nullable();
            $table->timestamp('fecha_hora_cierre')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rutas_acopio');
    }
};
