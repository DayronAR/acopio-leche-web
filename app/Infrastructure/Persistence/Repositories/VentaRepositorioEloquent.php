<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Repositories\VentaRepositorio;
use App\Domain\Venta as VentaDominio;
use App\Domain\VentaLinea as VentaLineaDominio;
use App\Infrastructure\Persistence\Eloquent\LineaVenta as LineaVentaEloquent;
use App\Infrastructure\Persistence\Eloquent\Venta as VentaEloquent;
use Illuminate\Support\Facades\DB;

final class VentaRepositorioEloquent implements VentaRepositorio
{
    public function guardar(VentaDominio $venta): void
    {
        DB::transaction(function () use ($venta) {
            $modelo = VentaEloquent::find($venta->id);
            $esNueva = $modelo === null;
            $modelo ??= new VentaEloquent;

            $modelo->id = $venta->id;
            $modelo->fecha = $venta->fecha;
            $modelo->tipo_documento_cliente = $venta->tipoDocumentoCliente;
            $modelo->numero_documento_cliente = $venta->numeroDocumentoCliente;
            $modelo->nombre_cliente = $venta->nombreCliente;
            $modelo->direccion_cliente = $venta->direccionCliente;
            $modelo->total = $venta->total;
            $modelo->anulada = $venta->anulada;
            $modelo->usuario_id = $venta->usuarioId;
            $modelo->motivo_anulacion = $venta->motivoAnulacion;
            $modelo->usuario_anulacion_id = $venta->usuarioAnulacionId;
            $modelo->fecha_anulacion = $venta->fechaAnulacion;
            $modelo->tipo_comprobante = $venta->tipoComprobante;
            $modelo->serie = $venta->serie;
            $modelo->correlativo = $venta->correlativo;
            $modelo->save();

            // Las líneas son un hecho histórico congelado (precio al momento), se escriben UNA
            // sola vez al crear la venta — un guardado posterior (anular) nunca las toca.
            if ($esNueva) {
                foreach ($venta->lineas as $linea) {
                    $lineaModelo = new LineaVentaEloquent;
                    $lineaModelo->id = $linea->id;
                    $lineaModelo->venta_id = $venta->id;
                    $lineaModelo->producto_venta_id = $linea->productoVentaId;
                    $lineaModelo->cantidad = $linea->cantidad;
                    $lineaModelo->precio_aplicado = $linea->precioAplicado;
                    $lineaModelo->tipo_precio = $linea->tipoPrecio;
                    $lineaModelo->subtotal = $linea->subtotal;
                    $lineaModelo->tipo_afectacion_igv = $linea->tipoAfectacionIgv;
                    $lineaModelo->tasa_igv = $linea->tasaIgv;
                    $lineaModelo->save();
                }
            }
        });
    }

    public function buscarPorId(string $id): ?VentaDominio
    {
        $modelo = VentaEloquent::with('lineas')->find($id);

        return $modelo === null ? null : $this->aDominio($modelo);
    }

    public function listarTodas(): array
    {
        return VentaEloquent::with('lineas')
            ->orderByDesc('fecha')
            ->get()
            ->map(fn (VentaEloquent $m) => $this->aDominio($m))
            ->all();
    }

    private function aDominio(VentaEloquent $modelo): VentaDominio
    {
        return new VentaDominio(
            id: $modelo->id,
            fecha: $modelo->fecha->toDateTimeImmutable(),
            tipoDocumentoCliente: $modelo->tipo_documento_cliente,
            numeroDocumentoCliente: $modelo->numero_documento_cliente,
            nombreCliente: $modelo->nombre_cliente,
            direccionCliente: $modelo->direccion_cliente,
            lineas: $modelo->lineas->map(fn (LineaVentaEloquent $l) => new VentaLineaDominio(
                id: $l->id,
                productoVentaId: $l->producto_venta_id,
                cantidad: $l->cantidad,
                precioAplicado: $l->precio_aplicado,
                tipoPrecio: $l->tipo_precio,
                subtotal: $l->subtotal,
                tipoAfectacionIgv: $l->tipo_afectacion_igv,
                tasaIgv: $l->tasa_igv,
            ))->all(),
            total: $modelo->total,
            anulada: $modelo->anulada,
            usuarioId: $modelo->usuario_id,
            motivoAnulacion: $modelo->motivo_anulacion,
            usuarioAnulacionId: $modelo->usuario_anulacion_id,
            fechaAnulacion: $modelo->fecha_anulacion?->toDateTimeImmutable(),
            tipoComprobante: $modelo->tipo_comprobante,
            serie: $modelo->serie,
            correlativo: $modelo->correlativo,
        );
    }
}
