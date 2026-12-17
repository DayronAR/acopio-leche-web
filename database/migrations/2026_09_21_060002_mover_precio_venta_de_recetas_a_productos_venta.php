<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): el precio de venta y el
 * IGV de una receta se mueven a App\Domain\ProductoVenta (vínculo manual desde la pantalla
 * "Productos de venta" — no hay forma automática de saber qué producto de venta correspondería a
 * cada receta existente, así que esta migración NO migra el dato, solo lo protege).
 *
 * Defensiva: si alguna receta ya tiene precio_venta_unidad configurado, ese valor se perdería al
 * borrar la columna sin que quede a dónde moverlo automáticamente — la migración FALLA listando
 * cuáles, para anotar esos precios a mano antes de continuar (y volver a cargarlos luego desde
 * "Productos de venta"). Sin recetas con precio configurado, pasa de largo.
 */
return new class extends Migration
{
    public function up(): void
    {
        $recetasConPrecio = DB::table('recetas')->whereNotNull('precio_venta_unidad')->get(['id', 'nombre_producto', 'precio_venta_unidad']);

        if ($recetasConPrecio->isNotEmpty()) {
            $detalle = $recetasConPrecio->map(fn ($r) => "«{$r->nombre_producto}» (id {$r->id}): S/ {$r->precio_venta_unidad}")->implode(', ');

            throw new RuntimeException(
                "No se puede continuar: hay recetas con precio de venta configurado que se perdería al quitar la columna: {$detalle}. ".
                'Anota esos precios y cárgalos manualmente en "Productos de venta" después de esta migración, luego vuelve a intentarlo.'
            );
        }

        Schema::table('recetas', function (Blueprint $table) {
            $table->dropColumn(['precio_venta_unidad', 'impuesto_porcentaje']);
        });
    }

    public function down(): void
    {
        Schema::table('recetas', function (Blueprint $table) {
            $table->decimal('precio_venta_unidad', 10, 2)->nullable();
            $table->decimal('impuesto_porcentaje', 5, 2)->nullable();
        });
    }
};
