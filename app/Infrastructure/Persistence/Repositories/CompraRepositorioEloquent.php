<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Compra as CompraDominio;
use App\Domain\LineaCompra as LineaCompraDominio;
use App\Domain\Repositories\CompraRepositorio;
use App\Infrastructure\Persistence\Eloquent\Compra as CompraEloquent;
use App\Infrastructure\Persistence\Eloquent\LineaCompra as LineaCompraEloquent;
use Illuminate\Support\Facades\DB;

final class CompraRepositorioEloquent implements CompraRepositorio
{
    public function guardar(CompraDominio $compra): void
    {
        DB::transaction(function () use ($compra) {
            $modelo = CompraEloquent::find($compra->id);
            $esNueva = $modelo === null;
            $modelo ??= new CompraEloquent;

            $modelo->id = $compra->id;
            $modelo->fecha = $compra->fecha;
            $modelo->numero_comprobante = $compra->numeroComprobante;
            $modelo->anulada = $compra->anulada;
            $modelo->usuario_id = $compra->usuarioId;
            $modelo->motivo_anulacion = $compra->motivoAnulacion;
            $modelo->usuario_anulacion_id = $compra->usuarioAnulacionId;
            $modelo->fecha_anulacion = $compra->fechaAnulacion;
            $modelo->save();

            // Las líneas son un hecho histórico congelado (costo al momento), se escriben UNA
            // sola vez al crear la compra — un guardado posterior (anular) nunca las toca.
            if ($esNueva) {
                foreach ($compra->lineas as $linea) {
                    $lineaModelo = new LineaCompraEloquent;
                    $lineaModelo->id = $linea->id;
                    $lineaModelo->compra_id = $compra->id;
                    $lineaModelo->insumo_id = $linea->insumoId;
                    $lineaModelo->cantidad = $linea->cantidad;
                    $lineaModelo->costo_unitario = $linea->costoUnitario;
                    $lineaModelo->subtotal = $linea->subtotal;
                    $lineaModelo->save();
                }
            }
        });
    }

    public function buscarPorId(string $id): ?CompraDominio
    {
        $modelo = CompraEloquent::with('lineas')->find($id);

        return $modelo === null ? null : $this->aDominio($modelo);
    }

    public function listarTodas(): array
    {
        return CompraEloquent::with('lineas')
            ->orderByDesc('fecha')
            ->get()
            ->map(fn (CompraEloquent $m) => $this->aDominio($m))
            ->all();
    }

    public function listarVigentesPorInsumoOrdenadasPorFecha(string $insumoId): array
    {
        return CompraEloquent::with('lineas')
            ->where('anulada', false)
            ->whereHas('lineas', fn ($q) => $q->where('insumo_id', $insumoId))
            ->orderBy('fecha')
            ->get()
            ->map(fn (CompraEloquent $m) => $this->aDominio($m))
            ->all();
    }

    private function aDominio(CompraEloquent $modelo): CompraDominio
    {
        return new CompraDominio(
            id: $modelo->id,
            fecha: $modelo->fecha->toDateTimeImmutable(),
            numeroComprobante: $modelo->numero_comprobante,
            lineas: $modelo->lineas->map(fn (LineaCompraEloquent $l) => new LineaCompraDominio(
                id: $l->id,
                insumoId: $l->insumo_id,
                cantidad: $l->cantidad,
                costoUnitario: $l->costo_unitario,
                subtotal: $l->subtotal,
            ))->all(),
            anulada: $modelo->anulada,
            usuarioId: $modelo->usuario_id,
            motivoAnulacion: $modelo->motivo_anulacion,
            usuarioAnulacionId: $modelo->usuario_anulacion_id,
            fechaAnulacion: $modelo->fecha_anulacion?->toDateTimeImmutable(),
        );
    }
}
