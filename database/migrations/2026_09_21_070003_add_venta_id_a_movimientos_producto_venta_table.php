<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * EXTENSIÓN PROPUESTA (Fase 3, pendiente de validar con el interesado): de qué Venta salió este
 * movimiento, si es de tipo VENTA o REVERSION_VENTA — null para PRODUCCION/REVERSION_PRODUCCION,
 * igual que produccion_derivado_id es null para VENTA/REVERSION_VENTA.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('movimientos_producto_venta', function (Blueprint $table) {
            $table->foreignUuid('venta_id')->nullable()->after('produccion_derivado_id')->constrained('ventas')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('movimientos_producto_venta', function (Blueprint $table) {
            $table->dropConstrainedForeignId('venta_id');
        });
    }
};
