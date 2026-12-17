<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * EXTENSIÓN PROPUESTA (Fase 3, pendiente de validar con el interesado): una línea de Venta —
 * copia el precio aplicado y su tipo (unitario/mayorista) en el momento de vender, para que un
 * cambio de precio posterior en ProductoVenta nunca altere una venta ya registrada (mismo
 * criterio que ConsumoInsumoProduccion con el costo). `cascadeOnDelete` en venta_id porque, igual
 * que consumos_insumo_produccion, "sin estas filas la venta no dice nada por sí sola: van con
 * ella" — pero una Venta nunca se borra físicamente (solo se anula), así que en la práctica esto
 * nunca se dispara.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lineas_venta', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('venta_id')->constrained('ventas')->cascadeOnDelete();
            $table->foreignUuid('producto_venta_id')->constrained('productos_venta')->restrictOnDelete();
            $table->unsignedInteger('cantidad');
            $table->decimal('precio_aplicado', 10, 2);
            $table->string('tipo_precio');
            $table->decimal('subtotal', 10, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lineas_venta');
    }
};
