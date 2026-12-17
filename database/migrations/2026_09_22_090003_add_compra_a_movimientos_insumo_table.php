<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): de qué Compra salió este
 * movimiento, si es de tipo INGRESO_COMPRA o REVERSION_COMPRA (ver App\Domain\TipoMovimiento\
 * IngresoCompra / ReversionCompra) — null para el resto de los tipos, igual que venta_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('movimientos_insumo', function (Blueprint $table) {
            $table->foreignUuid('compra_id')->nullable()->after('venta_id')->constrained('compras')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('movimientos_insumo', function (Blueprint $table) {
            $table->dropConstrainedForeignId('compra_id');
        });
    }
};
