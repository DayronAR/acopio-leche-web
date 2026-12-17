<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Trazabilidad opcional: de qué PlanProduccion salió esta producción, si vino de uno (ver
 * RegistrarProduccionDerivado). Nula para cualquier producción registrada suelta, sin plan
 * detrás — el plan nunca fue obligatorio, solo una ayuda de planificación.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('producciones_derivado', function (Blueprint $table) {
            $table->foreignUuid('plan_produccion_id')->nullable()->after('receta_id')->constrained('planes_produccion')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('producciones_derivado', function (Blueprint $table) {
            $table->dropConstrainedForeignId('plan_produccion_id');
        });
    }
};
