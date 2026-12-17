<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Enums\TipoComprobante;
use App\Domain\Repositories\SerieComprobanteRepositorio;
use App\Infrastructure\Persistence\Eloquent\SerieComprobante;
use Illuminate\Support\Facades\DB;

final class SerieComprobanteRepositorioEloquent implements SerieComprobanteRepositorio
{
    public function reservarSiguienteCorrelativo(TipoComprobante $tipo): array
    {
        return DB::transaction(function () use ($tipo) {
            $fila = SerieComprobante::where('tipo_comprobante', $tipo->value)
                ->lockForUpdate()
                ->firstOrFail();

            $fila->correlativo_actual++;
            $fila->save();

            return ['serie' => $fila->serie, 'correlativo' => $fila->correlativo_actual];
        });
    }
}
