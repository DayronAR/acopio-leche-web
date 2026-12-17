<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Enums\TipoMovimientoProducto;
use App\Domain\MovimientoProductoVenta as MovimientoProductoVentaDominio;
use App\Domain\Repositories\MovimientoProductoVentaRepositorio;
use App\Infrastructure\Persistence\Eloquent\MovimientoProductoVenta as MovimientoProductoVentaEloquent;

final class MovimientoProductoVentaRepositorioEloquent implements MovimientoProductoVentaRepositorio
{
    public function guardar(MovimientoProductoVentaDominio $movimiento): void
    {
        $modelo = new MovimientoProductoVentaEloquent;
        $modelo->id = $movimiento->id;
        $modelo->producto_venta_id = $movimiento->productoVentaId;
        $modelo->tipo = $movimiento->tipo;
        $modelo->cantidad = $movimiento->cantidad;
        $modelo->produccion_derivado_id = $movimiento->produccionDerivadoId;
        $modelo->venta_id = $movimiento->ventaId;
        $modelo->fecha = $movimiento->fecha;
        $modelo->save();
    }

    public function produccionYaSumoStock(string $productoVentaId, string $produccionDerivadoId): bool
    {
        return MovimientoProductoVentaEloquent::where('producto_venta_id', $productoVentaId)
            ->where('produccion_derivado_id', $produccionDerivadoId)
            ->where('tipo', TipoMovimientoProducto::PRODUCCION->value)
            ->exists();
    }
}
