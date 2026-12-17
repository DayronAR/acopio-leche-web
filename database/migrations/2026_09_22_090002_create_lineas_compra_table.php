<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): línea de una Compra (ver
 * App\Domain\LineaCompra). `cascadeOnDelete` en compra_id porque una línea no tiene sentido sin
 * su compra (mismo criterio que lineas_venta); `restrictOnDelete` en insumo_id (no se borra un
 * insumo con historial de compras).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lineas_compra', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('compra_id')->constrained('compras')->cascadeOnDelete();
            $table->foreignUuid('insumo_id')->constrained('insumos_lacteos')->restrictOnDelete();
            $table->decimal('cantidad', 14, 4);
            $table->decimal('costo_unitario', 14, 4);
            $table->decimal('subtotal', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lineas_compra');
    }
};
