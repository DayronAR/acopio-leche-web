<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\MovimientoInsumo as MovimientoInsumoDominio;
use App\Domain\Repositories\MovimientoInsumoRepositorio;
use App\Domain\TipoMovimiento\Ajuste;
use App\Domain\TipoMovimiento\Consumo;
use App\Domain\TipoMovimiento\Ingreso;
use App\Domain\TipoMovimiento\IngresoAcopio;
use App\Domain\TipoMovimiento\IngresoCompra;
use App\Domain\TipoMovimiento\Reversion;
use App\Domain\TipoMovimiento\ReversionCompra;
use App\Domain\TipoMovimiento\ReversionVenta;
use App\Domain\TipoMovimiento\TipoMovimiento;
use App\Domain\TipoMovimiento\Venta;
use App\Infrastructure\Persistence\Eloquent\MovimientoInsumo as MovimientoInsumoEloquent;

final class MovimientoInsumoRepositorioEloquent implements MovimientoInsumoRepositorio
{
    public function guardar(MovimientoInsumoDominio $movimiento): void
    {
        $modelo = MovimientoInsumoEloquent::find($movimiento->id) ?? new MovimientoInsumoEloquent;

        $modelo->id = $movimiento->id;
        $modelo->insumo_id = $movimiento->insumoId;
        $modelo->cantidad = $movimiento->cantidad;
        $modelo->fecha = $movimiento->fecha;

        $this->aplanarTipo($modelo, $movimiento->tipo);

        $modelo->save();
    }

    public function listarPorInsumo(string $insumoId): array
    {
        return MovimientoInsumoEloquent::where('insumo_id', $insumoId)
            ->orderByDesc('fecha')
            ->get()
            ->map(fn (MovimientoInsumoEloquent $m) => $this->aDominio($m))
            ->all();
    }

    private function aplanarTipo(MovimientoInsumoEloquent $modelo, TipoMovimiento $tipo): void
    {
        $modelo->tipo = match (true) {
            $tipo instanceof Ingreso => 'INGRESO',
            $tipo instanceof Consumo => 'CONSUMO',
            $tipo instanceof Reversion => 'REVERSION',
            $tipo instanceof Venta => 'VENTA',
            $tipo instanceof ReversionVenta => 'REVERSION_VENTA',
            $tipo instanceof IngresoCompra => 'INGRESO_COMPRA',
            $tipo instanceof ReversionCompra => 'REVERSION_COMPRA',
            $tipo instanceof IngresoAcopio => 'INGRESO_ACOPIO',
            $tipo instanceof Ajuste => 'AJUSTE',
            default => throw new \LogicException('TipoMovimiento no manejado: '.$tipo::class),
        };

        $modelo->precio_unitario = match (true) {
            $tipo instanceof Ingreso => $tipo->precioUnitario,
            $tipo instanceof IngresoAcopio => $tipo->precioUnitario,
            $tipo instanceof IngresoCompra => $tipo->costoUnitario,
            default => null,
        };
        $modelo->notas = match (true) {
            $tipo instanceof Ingreso => $tipo->notas,
            $tipo instanceof IngresoAcopio => $tipo->notas,
            default => null,
        };
        $modelo->detalle_produccion_derivado_id = match (true) {
            $tipo instanceof Consumo => $tipo->detalleProduccionDerivadoId,
            $tipo instanceof Reversion => $tipo->detalleProduccionDerivadoId,
            default => null,
        };
        $modelo->venta_id = match (true) {
            $tipo instanceof Venta => $tipo->ventaId,
            $tipo instanceof ReversionVenta => $tipo->ventaId,
            default => null,
        };
        $modelo->compra_id = match (true) {
            $tipo instanceof IngresoCompra => $tipo->compraId,
            $tipo instanceof ReversionCompra => $tipo->compraId,
            default => null,
        };
        $modelo->tipo_ajuste = $tipo instanceof Ajuste ? $tipo->tipoAjuste : null;
        $modelo->ajuste_es_incremento = $tipo instanceof Ajuste ? $tipo->esIncremento : null;
        $modelo->motivo_ajuste = $tipo instanceof Ajuste ? $tipo->motivo : null;
        $modelo->usuario_ajuste_id = $tipo instanceof Ajuste ? $tipo->usuarioId : null;
    }

    private function desaplanarTipo(MovimientoInsumoEloquent $modelo): TipoMovimiento
    {
        return match ($modelo->tipo) {
            'INGRESO' => new Ingreso(precioUnitario: $modelo->precio_unitario, notas: $modelo->notas),
            'CONSUMO' => new Consumo($modelo->detalle_produccion_derivado_id),
            'REVERSION' => new Reversion($modelo->detalle_produccion_derivado_id),
            'VENTA' => new Venta($modelo->venta_id),
            'REVERSION_VENTA' => new ReversionVenta($modelo->venta_id),
            'INGRESO_COMPRA' => new IngresoCompra(compraId: $modelo->compra_id, costoUnitario: $modelo->precio_unitario),
            'REVERSION_COMPRA' => new ReversionCompra($modelo->compra_id),
            'INGRESO_ACOPIO' => new IngresoAcopio(precioUnitario: $modelo->precio_unitario, notas: $modelo->notas),
            'AJUSTE' => new Ajuste(tipoAjuste: $modelo->tipo_ajuste, esIncremento: (bool) $modelo->ajuste_es_incremento, motivo: $modelo->motivo_ajuste, usuarioId: $modelo->usuario_ajuste_id),
            default => throw new \LogicException("tipo de movimiento desconocido: {$modelo->tipo}"),
        };
    }

    private function aDominio(MovimientoInsumoEloquent $modelo): MovimientoInsumoDominio
    {
        return new MovimientoInsumoDominio(
            id: $modelo->id,
            insumoId: $modelo->insumo_id,
            cantidad: $modelo->cantidad,
            tipo: $this->desaplanarTipo($modelo),
            fecha: $modelo->fecha->toDateTimeImmutable(),
        );
    }
}
