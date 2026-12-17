<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * EXTENSIÓN PROPUESTA (Fase 4, pendiente de validar con el interesado): un solo punto de venta,
 * así que cada TipoComprobante tiene una serie FIJA (B001/F001, ver App\Domain\Enums\
 * TipoComprobante) — esta tabla solo lleva el correlativo actual de cada una. Sembrada por
 * SeriesComprobanteSeeder con correlativo_actual=0 (idempotente, corre siempre en
 * DatabaseSeeder). `serie` es la clave primaria porque nunca hay dos filas para la misma serie.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('series_comprobante', function (Blueprint $table) {
            $table->string('serie')->primary();
            $table->string('tipo_comprobante')->unique();
            $table->unsignedInteger('correlativo_actual')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('series_comprobante');
    }
};
