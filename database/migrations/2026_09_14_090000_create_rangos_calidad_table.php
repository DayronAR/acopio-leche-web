<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sin equivalente en el móvil: allá los rangos están fijos en el código
        // (EvaluadorCalidad.RangosPermitidos). Aquí se vuelven configurables (Fase 3).
        Schema::create('rangos_calidad', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('parametro')->unique();
            $table->decimal('rango_min', 10, 3);
            $table->decimal('rango_max', 10, 3);
            $table->foreignUuid('actualizado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rangos_calidad');
    }
};
