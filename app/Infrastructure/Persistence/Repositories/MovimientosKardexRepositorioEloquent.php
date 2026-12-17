<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Enums\TipoMovimientoProducto;
use App\Domain\Kardex\MovimientoKardex;
use App\Domain\Repositories\MovimientosKardexRepositorio;
use App\Infrastructure\Persistence\Eloquent\DetalleProduccionDerivado;
use App\Infrastructure\Persistence\Eloquent\MovimientoInsumo;
use App\Infrastructure\Persistence\Eloquent\MovimientoProductoVenta;
use App\Infrastructure\Persistence\Eloquent\ProductoVenta;
use App\Infrastructure\Persistence\Eloquent\Venta;

final class MovimientosKardexRepositorioEloquent implements MovimientosKardexRepositorio
{
    public function deInsumo(string $insumoId): array
    {
        return MovimientoInsumo::with(['compra', 'detalleProduccion.produccion', 'usuarioAjuste'])
            ->where('insumo_id', $insumoId)
            ->orderBy('fecha')
            ->orderBy('created_at')
            ->get()
            ->map(function (MovimientoInsumo $m): MovimientoKardex {
                $fecha = $m->fecha->toDateTimeImmutable();
                $lote = $m->detalleProduccion?->produccion?->codigo_lote;
                $compra = $m->compra?->numero_comprobante;

                return match ($m->tipo) {
                    'INGRESO' => new MovimientoKardex($fecha, 'Ingreso inicial', $m->notas, true, $m->cantidad, $m->precio_unitario),
                    'INGRESO_ACOPIO' => new MovimientoKardex($fecha, 'Ingreso de acopio', $m->notas, true, $m->cantidad, $m->precio_unitario),
                    'INGRESO_COMPRA' => new MovimientoKardex($fecha, 'Compra', $compra ? "Comprobante {$compra}" : null, true, $m->cantidad, $m->precio_unitario, registraCostoComo: "compra:{$m->compra_id}"),
                    'REVERSION_COMPRA' => new MovimientoKardex($fecha, 'Anulación de compra', $compra ? "Comprobante {$compra}" : null, false, $m->cantidad, usaCostoDe: "compra:{$m->compra_id}"),
                    'CONSUMO' => new MovimientoKardex($fecha, 'Consumo en producción', $lote ? "Lote {$lote}" : null, false, $m->cantidad, registraCostoComo: "produccion:{$m->detalle_produccion_derivado_id}"),
                    'REVERSION' => new MovimientoKardex($fecha, 'Anulación de producción', $lote ? "Lote {$lote}" : null, true, $m->cantidad, usaCostoDe: "produccion:{$m->detalle_produccion_derivado_id}"),
                    'VENTA' => new MovimientoKardex($fecha, 'Venta', $this->comprobante($m->venta_id), false, $m->cantidad, registraCostoComo: "venta:{$m->venta_id}"),
                    'REVERSION_VENTA' => new MovimientoKardex($fecha, 'Anulación de venta', $this->comprobante($m->venta_id), true, $m->cantidad, usaCostoDe: "venta:{$m->venta_id}"),
                    'AJUSTE' => new MovimientoKardex(
                        $fecha,
                        'Ajuste: '.($m->tipo_ajuste?->etiqueta() ?? ''),
                        trim(($m->motivo_ajuste ?? '').($m->usuarioAjuste ? ' — '.$m->usuarioAjuste->nombre_completo : '')) ?: null,
                        (bool) $m->ajuste_es_incremento,
                        $m->cantidad,
                    ),
                    default => throw new \LogicException("Tipo de movimiento de insumo desconocido: {$m->tipo}"),
                };
            })
            ->values()
            ->all();
    }

    public function deProducto(string $productoVentaId): array
    {
        $recetaId = ProductoVenta::whereKey($productoVentaId)->value('receta_id');

        // Costo unitario de cada producción de esta receta: costo de la línea / unidades.
        $costoPorProduccion = DetalleProduccionDerivado::where('receta_id', $recetaId)
            ->where('cantidad_unidades_producidas', '>', 0)
            ->get(['produccion_derivado_id', 'costo_total', 'cantidad_unidades_producidas'])
            ->mapWithKeys(fn ($d) => [$d->produccion_derivado_id => (float) bcdiv((string) $d->costo_total, (string) $d->cantidad_unidades_producidas, 10)]);

        return MovimientoProductoVenta::with(['produccion'])
            ->where('producto_venta_id', $productoVentaId)
            ->orderBy('fecha')
            ->orderBy('created_at')
            ->get()
            ->map(function (MovimientoProductoVenta $m) use ($costoPorProduccion): MovimientoKardex {
                $fecha = $m->fecha->toDateTimeImmutable();
                $lote = $m->produccion?->codigo_lote;

                return match ($m->tipo) {
                    TipoMovimientoProducto::PRODUCCION => new MovimientoKardex($fecha, 'Producción', $lote ? "Lote {$lote}" : null, true, (float) $m->cantidad, $costoPorProduccion[$m->produccion_derivado_id] ?? null, registraCostoComo: "produccion:{$m->produccion_derivado_id}"),
                    TipoMovimientoProducto::REVERSION_PRODUCCION => new MovimientoKardex($fecha, 'Anulación de producción', $lote ? "Lote {$lote}" : null, false, (float) $m->cantidad, usaCostoDe: "produccion:{$m->produccion_derivado_id}"),
                    TipoMovimientoProducto::VENTA => new MovimientoKardex($fecha, 'Venta', $this->comprobante($m->venta_id), false, (float) $m->cantidad, registraCostoComo: "venta:{$m->venta_id}"),
                    TipoMovimientoProducto::REVERSION_VENTA => new MovimientoKardex($fecha, 'Anulación de venta', $this->comprobante($m->venta_id), true, (float) $m->cantidad, usaCostoDe: "venta:{$m->venta_id}"),
                };
            })
            ->values()
            ->all();
    }

    /** @var array<string, ?string> */
    private array $comprobantes = [];

    private function comprobante(?string $ventaId): ?string
    {
        if ($ventaId === null) {
            return null;
        }

        if (! array_key_exists($ventaId, $this->comprobantes)) {
            $venta = Venta::find($ventaId);
            $this->comprobantes[$ventaId] = $venta === null
                ? null
                : ucfirst(strtolower($venta->tipo_comprobante->value)).' '.$venta->serie.'-'.str_pad((string) $venta->correlativo, 6, '0', STR_PAD_LEFT);
        }

        return $this->comprobantes[$ventaId];
    }
}
