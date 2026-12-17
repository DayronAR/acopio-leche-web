<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Elimina el módulo de planificación de producción (planes_produccion): decisión confirmada con
 * el interesado, se descarta por completo — no era más que "intención de producir" sin costo ni
 * stock detrás (ver App\Domain\PlanProduccion, ya borrado). Un plan de prueba sin producción real
 * asociada existía en la base real al momento de esta migración; se descarta también.
 *
 * Orden obligatorio: primero la columna que referencia planes_produccion (tiene
 * restrictOnDelete), después la tabla — al revés, el FK lo impide.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('producciones_derivado', function (Blueprint $table) {
            $table->dropConstrainedForeignId('plan_produccion_id');
        });

        Schema::dropIfExists('planes_produccion');
    }

    public function down(): void
    {
        Schema::create('planes_produccion', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('receta_id')->constrained('recetas')->restrictOnDelete();
            $table->unsignedInteger('numero_lotes');
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->string('prioridad');
            $table->string('estado');
            $table->foreignUuid('responsable_id')->constrained('users')->restrictOnDelete();
            $table->string('notas')->nullable();
            $table->timestamps();
        });

        Schema::table('producciones_derivado', function (Blueprint $table) {
            $table->foreignUuid('plan_produccion_id')->nullable()->after('receta_id')->constrained('planes_produccion')->restrictOnDelete();
        });
    }
};
