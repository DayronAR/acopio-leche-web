<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * EXTENSIÓN PROPUESTA (Fase 3, pendiente de validar con el interesado): una venta de productos
 * de venta (ver App\Domain\Venta). El cliente se guarda directo acá (sin tabla `clientes`
 * aparte — no hay pantalla de catálogo de clientes pedida, y una venta minorista no repite
 * cliente con frecuencia); todos sus campos son nullable para admitir "cliente varios"
 * (venta anónima, boleta bajo el umbral que exige identificación).
 *
 * Baja lógica: `anulada` — nunca se borra una venta, se anula (App\Application\Ventas\AnularVenta),
 * mismo patrón que ProduccionDerivado. `usuario_anulacion_id`/`motivo_anulacion`/`fecha_anulacion`
 * son un solo evento (no hay "reactivar una venta"), así que van como columnas de la misma fila
 * — igual que entregas.estado_cancelacion_*, no como un log de eventos aparte.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ventas', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->timestamp('fecha');
            $table->string('tipo_documento_cliente')->nullable();
            $table->string('numero_documento_cliente')->nullable();
            $table->string('nombre_cliente')->nullable();
            $table->string('direccion_cliente')->nullable();
            $table->decimal('total', 10, 2);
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
        Schema::dropIfExists('ventas');
    }
};
