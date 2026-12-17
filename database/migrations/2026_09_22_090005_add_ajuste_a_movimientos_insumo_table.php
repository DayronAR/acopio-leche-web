<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): datos de un movimiento
 * de tipo AJUSTE (ver App\Domain\TipoMovimiento\Ajuste) — reutiliza `movimientos_insumo` en vez
 * de una tabla aparte, mismo patrón que Ingreso/Consumo/Reversión ya conviven ahí. Todos
 * nullable porque solo aplican al tipo AJUSTE.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('movimientos_insumo', function (Blueprint $table) {
            $table->string('tipo_ajuste')->nullable()->after('compra_id');
            $table->boolean('ajuste_es_incremento')->nullable()->after('tipo_ajuste');
            $table->string('motivo_ajuste')->nullable()->after('ajuste_es_incremento');
            $table->foreignUuid('usuario_ajuste_id')->nullable()->after('motivo_ajuste')->constrained('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('movimientos_insumo', function (Blueprint $table) {
            $table->dropConstrainedForeignId('usuario_ajuste_id');
            $table->dropColumn(['tipo_ajuste', 'motivo_ajuste']);
        });
    }
};
