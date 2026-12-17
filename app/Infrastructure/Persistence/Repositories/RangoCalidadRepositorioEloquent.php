<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\RangoCalidad as RangoCalidadDominio;
use App\Domain\Repositories\RangoCalidadRepositorio;
use App\Infrastructure\Persistence\Eloquent\RangoCalidad as RangoCalidadEloquent;

final class RangoCalidadRepositorioEloquent implements RangoCalidadRepositorio
{
    public function listarTodos(): array
    {
        return RangoCalidadEloquent::orderBy('parametro')
            ->get()
            ->map(fn (RangoCalidadEloquent $m) => new RangoCalidadDominio(
                id: $m->id,
                parametro: $m->parametro,
                rangoMin: $m->rango_min,
                rangoMax: $m->rango_max,
                actualizadoPor: $m->actualizado_por,
            ))
            ->all();
    }

    public function guardar(RangoCalidadDominio $rango): void
    {
        $modelo = RangoCalidadEloquent::find($rango->id) ?? new RangoCalidadEloquent();

        $modelo->id = $rango->id;
        $modelo->parametro = $rango->parametro;
        $modelo->rango_min = $rango->rangoMin;
        $modelo->rango_max = $rango->rangoMax;
        $modelo->actualizado_por = $rango->actualizadoPor;
        $modelo->save();
    }
}
