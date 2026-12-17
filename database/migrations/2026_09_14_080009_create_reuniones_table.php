<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reuniones', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('tipo');
            $table->string('tema');
            $table->date('fecha');
            $table->unsignedSmallInteger('hora_inicio_minutos'); // minutos desde medianoche (0..1439)
            $table->unsignedSmallInteger('hora_fin_minutos');
            // EXTENSIÓN PROPUESTA — pendiente de validar con el interesado
            $table->string('lugar');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reuniones');
    }
};
