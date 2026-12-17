<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Se elimina el módulo "Proveedor de insumos": registrar una compra ya no pide proveedor.
 * Verificado antes de esta migración: la tabla `compras` está vacía (0 filas) en desarrollo, así
 * que se elimina la columna directamente (no solo nullable) sin pérdida de datos. Si en
 * producción llegara a haber compras con proveedor ya registrado, esos datos históricos se
 * perderían con este enfoque.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('compras', function (Blueprint $table) {
            $table->dropConstrainedForeignId('proveedor_insumo_id');
        });
    }

    public function down(): void
    {
        Schema::table('compras', function (Blueprint $table) {
            $table->foreignUuid('proveedor_insumo_id')->after('fecha')->constrained('proveedores_insumo')->restrictOnDelete();
        });
    }
};
