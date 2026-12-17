<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * EXTENSIÓN PROPUESTA (Fase 3, pendiente de validar con el interesado): de qué Venta salió este
 * movimiento, si es de tipo VENTA o REVERSION_VENTA (ver App\Domain\TipoMovimiento\Venta /
 * ReversionVenta) — null para el resto de los tipos, igual que produccion_derivado_id es null
 * fuera de CONSUMO/REVERSION.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('movimientos_insumo', function (Blueprint $table) {
            $table->foreignUuid('venta_id')->nullable()->after('produccion_derivado_id')->constrained('ventas')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('movimientos_insumo', function (Blueprint $table) {
            $table->dropConstrainedForeignId('venta_id');
        });
    }
};
