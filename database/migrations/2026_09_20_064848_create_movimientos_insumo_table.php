<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Historial de stock de un insumo: INGRESO (compra), CONSUMO (lo gastó una producción) o
 * REVERSIÓN (se anuló la producción que lo había consumido — repone cantidad, nunca borra el
 * Consumo original). precio_unitario/notas solo aplican a INGRESO; producto_derivado_id solo a
 * CONSUMO y REVERSIÓN — se validan en el dominio (App\Domain\TipoMovimiento), no con CHECK aquí,
 * igual que el resto de los "tipo" polimórficos del proyecto (ver entregas.estado_tipo).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimientos_insumo', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('insumo_id')->constrained('insumos_lacteos')->restrictOnDelete();
            $table->string('tipo');
            $table->decimal('cantidad', 10, 2);
            $table->decimal('precio_unitario', 10, 2)->nullable();
            $table->string('notas')->nullable();
            $table->foreignUuid('produccion_derivado_id')->nullable()->constrained('producciones_derivado')->restrictOnDelete();
            $table->timestamp('fecha');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_insumo');
    }
};
