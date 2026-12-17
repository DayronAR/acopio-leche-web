<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): historial de stock de un
 * ProductoVenta con origen=RECETA — mismo espíritu que movimientos_insumo. `tipo` (PRODUCCION |
 * REVERSION_PRODUCCION | VENTA) se valida en el dominio (App\Domain\Enums\TipoMovimientoProducto),
 * no con CHECK aquí, igual que el resto de los "tipo" polimórficos del proyecto.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimientos_producto_venta', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('producto_venta_id')->constrained('productos_venta')->restrictOnDelete();
            $table->string('tipo');
            $table->unsignedInteger('cantidad');
            $table->foreignUuid('produccion_derivado_id')->nullable()->constrained('producciones_derivado')->restrictOnDelete();
            $table->timestamp('fecha');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_producto_venta');
    }
};
