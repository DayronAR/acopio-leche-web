<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\ProduccionDerivado;
use App\Infrastructure\Persistence\Eloquent\ProductoVenta;
use Illuminate\Http\JsonResponse;

/**
 * Lo mismo que la sección Inventario de la web, para que el ADMINISTRADOR lo vea en la app (solo
 * lectura; la app guarda la última copia para verla sin señal): insumos y productos de venta con
 * su stock, y las producciones de derivados de los últimos 60 días.
 */
final class InventarioController extends Controller
{
    private const DIAS_PRODUCCION = 60;

    public function __invoke(): JsonResponse
    {
        $insumos = InsumoLacteo::where('activo', true)->orderBy('nombre_insumo')->get()->map(fn (InsumoLacteo $i) => [
            'id' => $i->id,
            'nombre' => $i->nombre_insumo,
            'unidad' => $i->unidad_medida->abreviatura(),
            'origen' => $i->origen_ingreso->etiqueta(),
            'stock' => $this->decimal($i->cantidad_disponible, 4),
            'stock_minimo' => $this->decimal($i->stock_minimo, 4),
            'stock_bajo' => $i->stockBajo(),
            'costo_unitario' => $this->decimal($i->precio_por_unidad, 4),
        ])->all();

        $productos = ProductoVenta::orderBy('nombre')->get()->map(fn (ProductoVenta $p) => [
            'id' => $p->id,
            'nombre' => $p->nombre,
            'unidad' => $p->unidad_medida->abreviatura(),
            'vendible' => $p->estado->value === 'CONFIGURADO',
            'estado_etiqueta' => $p->estado->etiqueta(),
            'stock' => $p->stock_propio,
            'precio_unitario' => $this->decimal($p->precio_unitario, 2),
            'precio_mayorista' => $this->decimal($p->precio_mayorista, 2),
            'cantidad_minima_mayorista' => $p->cantidad_minima_mayorista,
        ])->all();

        $producciones = ProduccionDerivado::with(['detalle.receta', 'responsable'])
            ->whereDate('fecha_produccion', '>=', now()->subDays(self::DIAS_PRODUCCION))
            ->orderByDesc('fecha_produccion')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (ProduccionDerivado $p) => [
                'id' => $p->id,
                'codigo_lote' => $p->codigo_lote,
                'fecha' => $p->fecha_produccion->format('Y-m-d'),
                'responsable' => $p->responsable?->nombre_completo,
                'observaciones' => $p->observaciones,
                'lineas' => $p->detalle->map(fn ($d) => [
                    'producto' => $d->receta?->nombre_producto,
                    'unidades' => $d->cantidad_unidades_producidas,
                    'costo_total' => $this->decimal($d->costo_total, 2),
                    'anulada' => $d->anulada,
                ])->values()->all(),
            ])->all();

        return response()->json([
            'insumos' => $insumos,
            'productos' => $productos,
            'producciones' => $producciones,
        ]);
    }

    private function decimal(float|string|null $valor, int $decimales): ?string
    {
        return $valor === null ? null : number_format((float) $valor, $decimales, '.', '');
    }
}
