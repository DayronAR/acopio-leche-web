<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Necesario para la Fase 6 (Auditoría): "cambios de precio" exige saber quién los
        // hizo. Mismo patrón que rangos_calidad.actualizado_por.
        Schema::table('precios_temporada', function (Blueprint $table) {
            $table->foreignUuid('actualizado_por')->nullable()->after('precio_por_litro')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('precios_temporada', function (Blueprint $table) {
            $table->dropConstrainedForeignId('actualizado_por');
        });
    }
};
