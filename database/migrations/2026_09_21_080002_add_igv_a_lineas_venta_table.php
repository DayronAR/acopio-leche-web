<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * EXTENSIÓN PROPUESTA (Fase 4, pendiente de validar con el interesado): tipoAfectacionIgv y
 * tasaIgv de App\Domain\VentaLinea, congelados al vender — un cambio posterior del IGV del
 * ProductoVenta o de la tasa vigente (config('comprobantes.tasa_igv')) nunca debe alterar un
 * comprobante ya emitido. No nullable: `lineas_venta` no tiene filas antes de esta migración.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lineas_venta', function (Blueprint $table) {
            $table->string('tipo_afectacion_igv')->after('subtotal');
            $table->decimal('tasa_igv', 5, 2)->after('tipo_afectacion_igv');
        });
    }

    public function down(): void
    {
        Schema::table('lineas_venta', function (Blueprint $table) {
            $table->dropColumn(['tipo_afectacion_igv', 'tasa_igv']);
        });
    }
};
