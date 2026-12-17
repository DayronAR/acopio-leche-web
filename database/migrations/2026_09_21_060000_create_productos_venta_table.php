<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): un producto que se
 * vende (ver App\Domain\ProductoVenta). Nace PENDIENTE_CONFIGURACION vía ProductosVentaSeeder,
 * sin insumo/receta vinculado ni precios — por eso casi todas las columnas de acá son nullable.
 *
 * `receta_id`/`insumo_id` únicos (nullable): a lo más un producto de venta por receta o insumo.
 * `origen` decide cuál de los dos admite este producto (fijo desde el seed, nunca cambia).
 * `stock_propio` solo se usa (y nunca es null) cuando origen=RECETA — con origen=INSUMO el stock
 * real es insumos_lacteos.cantidad_disponible del insumo vinculado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('productos_venta', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nombre');
            $table->string('unidad_medida');
            $table->string('origen');
            $table->string('estado');
            $table->foreignUuid('receta_id')->nullable()->unique()->constrained('recetas')->restrictOnDelete();
            $table->foreignUuid('insumo_id')->nullable()->unique()->constrained('insumos_lacteos')->restrictOnDelete();
            $table->unsignedInteger('stock_propio')->nullable();
            $table->decimal('precio_unitario', 10, 2)->nullable();
            $table->decimal('precio_mayorista', 10, 2)->nullable();
            $table->unsignedInteger('cantidad_minima_mayorista')->nullable();
            $table->string('tipo_afectacion_igv')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('productos_venta');
    }
};
