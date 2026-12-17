<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): una compra de insumos
 * (ver App\Domain\Compra). Baja lógica: `anulada` — nunca se borra, se anula
 * (App\Application\Compras\AnularCompra), mismo patrón que Venta/ProduccionDerivado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compras', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->timestamp('fecha');
            $table->foreignUuid('proveedor_insumo_id')->constrained('proveedores_insumo')->restrictOnDelete();
            $table->string('numero_comprobante');
            $table->boolean('anulada')->default(false);
            $table->foreignUuid('usuario_id')->constrained('users')->restrictOnDelete();
            $table->string('motivo_anulacion')->nullable();
            $table->foreignUuid('usuario_anulacion_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('fecha_anulacion')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compras');
    }
};
