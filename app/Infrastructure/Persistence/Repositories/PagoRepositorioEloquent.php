<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\PagoEntrega as PagoDominio;
use App\Domain\Repositories\PagoRepositorio;
use App\Infrastructure\Persistence\Eloquent\PagoEntrega as PagoEloquent;

final class PagoRepositorioEloquent implements PagoRepositorio
{
    public function guardar(PagoDominio $pago): void
    {
        $modelo = PagoEloquent::find($pago->id) ?? new PagoEloquent();

        $modelo->id = $pago->id;
        $modelo->liquidacion_id = $pago->liquidacionId;
        $modelo->proveedor_id = $pago->proveedorId;
        $modelo->monto = $pago->monto;
        $modelo->fecha_hora = $pago->fechaHora;
        $modelo->encargado_id = $pago->encargadoId;
        $modelo->metodo_pago = $pago->metodoPago;
        $modelo->notas = $pago->notas;
        $modelo->save();
    }
}
