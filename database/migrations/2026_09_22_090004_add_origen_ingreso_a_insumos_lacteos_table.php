<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): de dónde puede entrar
 * stock nuevo a este insumo — ver App\Domain\Enums\OrigenIngresoInsumo. Fijo desde el alta,
 * nunca editable. Default 'COMPRA' para no romper insumos existentes; la reclasificación puntual
 * de "Leche cruda" a ACOPIO en la base real se hace a mano después de migrar (no en el up() de
 * esta migración: es una corrección de datos reales, no un cambio de esquema).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('insumos_lacteos', function (Blueprint $table) {
            $table->string('origen_ingreso')->default('COMPRA')->after('unidad_medida');
        });
    }

    public function down(): void
    {
        Schema::table('insumos_lacteos', function (Blueprint $table) {
            $table->dropColumn('origen_ingreso');
        });
    }
};
