<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Simplificación pedida por el usuario: todo producto de venta viene de una receta (1 a 1) — ya
 * no existe la opción de vincularlo directo a un insumo (ver App\Domain\ProductoVenta).
 *
 * Verificado antes de escribir esta migración: el único producto de origen insumo es
 * "Leche fresca" (vinculada al insumo "Leche cruda"), sin receta. Se le crea una receta nueva de
 * un solo ingrediente (el insumo que ya tenía vinculado, 1:1) y se re-vincula el producto
 * existente a esa receta, sin tocar su stock ni sus precios. Si aparece algún OTRO producto de
 * origen insumo que no se esperaba, la migración falla listándolo en vez de reasignarlo a
 * ciegas — nunca se descarta o improvisa un vínculo para datos que no se revisaron primero.
 *
 * Además de origen=INSUMO, se verificó contra el respaldo del servidor una TERCERA categoría no
 * contemplada originalmente: productos huérfanos de un flujo viejo (ver docblock de
 * EstadoProductoVenta: "antes un ProductoVenta nacía PENDIENTE_CONFIGURACION, sin insumo/receta
 * vinculado") que GuardarProductoVenta ya no usa — siempre asigna receta_id de una. Sin
 * insumo_id NI receta_id: no pueden sobrevivir al NOT NULL de más abajo. Se borran, pero solo
 * los que están realmente vacíos (sin movimientos de stock ni líneas de venta, verificado en el
 * servidor) — igual que con origen=INSUMO inesperado, si alguno SÍ tuviera datos reales
 * encadenados la migración se detiene en vez de borrarlos a ciegas.
 */
return new class extends Migration
{
    public function up(): void
    {
        $productosOrigenInsumo = DB::table('productos_venta')->whereNotNull('insumo_id')->get();

        $inesperados = $productosOrigenInsumo->reject(fn ($p) => $p->nombre === 'Leche fresca');

        if ($inesperados->isNotEmpty()) {
            $detalle = $inesperados->map(fn ($p) => "«{$p->nombre}» (id {$p->id})")->implode(', ');

            throw new RuntimeException(
                "No se puede continuar: hay productos de venta de origen insumo que no se esperaban: {$detalle}. ".
                'Revisa a mano a qué receta deberían vincularse antes de continuar.'
            );
        }

        $lecheFresca = $productosOrigenInsumo->firstWhere('nombre', 'Leche fresca');

        if ($lecheFresca !== null) {
            $ahora = now();
            $recetaId = (string) Str::uuid();

            DB::table('recetas')->insert([
                'id' => $recetaId,
                'nombre_producto' => 'Leche fresca',
                'categoria' => 'OTRO',
                'tiempo_preparacion_minutos' => 0,
                'tiempo_proceso_minutos' => 0,
                'temperatura_conservacion' => 'Refrigerada',
                'activa' => true,
                'es_demostracion' => false,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);

            DB::table('ingredientes_receta')->insert([
                'id' => (string) Str::uuid(),
                'receta_id' => $recetaId,
                'insumo_id' => $lecheFresca->insumo_id,
                'cantidad' => 1,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);

            DB::table('productos_venta')->where('id', $lecheFresca->id)->update([
                'receta_id' => $recetaId,
                'insumo_id' => null,
                'stock_propio' => $lecheFresca->stock_propio ?? 0,
                'updated_at' => $ahora,
            ]);
        }

        $huerfanos = DB::table('productos_venta')->whereNull('receta_id')->whereNull('insumo_id')->get();

        if ($huerfanos->isNotEmpty()) {
            $idsHuerfanos = $huerfanos->pluck('id')->all();

            $conDatosReales = DB::table('movimientos_producto_venta')->whereIn('producto_venta_id', $idsHuerfanos)->exists()
                || DB::table('lineas_venta')->whereIn('producto_venta_id', $idsHuerfanos)->exists();

            if ($conDatosReales) {
                $detalle = $huerfanos->map(fn ($p) => "«{$p->nombre}» (id {$p->id})")->implode(', ');

                throw new RuntimeException(
                    'No se puede continuar: hay productos de venta huérfanos (sin receta ni insumo) con movimientos o '.
                    "ventas asociadas: {$detalle}. Revisa a mano antes de continuar — no se borran datos reales a ciegas."
                );
            }

            Log::info('Migración 100007_simplificar_producto_venta_solo_receta: se borraron productos_venta huérfanos (sin receta, sin insumo, sin movimientos ni ventas).', [
                'productos' => $huerfanos->map(fn ($p) => ['id' => $p->id, 'nombre' => $p->nombre])->all(),
            ]);

            DB::table('productos_venta')->whereIn('id', $idsHuerfanos)->delete();
        }

        // Separado en tres ALTER: MySQL exige soltar primero la FK (no deja tocar el índice
        // único mientras la constraint la usa) y SQLite exige soltar primero el índice único
        // (si no, se queda un índice huérfano apuntando a una columna que ya no existe) — el
        // único orden que funciona en ambos motores es FK, luego único, luego columnas.
        Schema::table('productos_venta', function (Blueprint $table) {
            $table->dropForeign(['insumo_id']);
        });

        Schema::table('productos_venta', function (Blueprint $table) {
            $table->dropUnique(['insumo_id']);
        });

        Schema::table('productos_venta', function (Blueprint $table) {
            $table->dropColumn(['origen', 'insumo_id']);
        });

        Schema::table('productos_venta', function (Blueprint $table) {
            $table->uuid('receta_id')->nullable(false)->change();
            $table->unsignedInteger('stock_propio')->nullable(false)->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('productos_venta', function (Blueprint $table) {
            $table->uuid('receta_id')->nullable()->change();
            $table->unsignedInteger('stock_propio')->nullable()->change();
        });

        Schema::table('productos_venta', function (Blueprint $table) {
            $table->string('origen')->default('RECETA');
            $table->foreignUuid('insumo_id')->nullable()->unique()->constrained('insumos_lacteos')->restrictOnDelete();
        });
    }
};
