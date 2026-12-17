<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\InsumoLacteo as InsumoLacteoDominio;
use App\Domain\Repositories\InsumoLacteoRepositorio;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo as InsumoLacteoEloquent;

final class InsumoLacteoRepositorioEloquent implements InsumoLacteoRepositorio
{
    public function guardar(InsumoLacteoDominio $insumo): void
    {
        $modelo = InsumoLacteoEloquent::find($insumo->id) ?? new InsumoLacteoEloquent;

        $modelo->id = $insumo->id;
        $modelo->nombre_insumo = $insumo->nombreInsumo;
        $modelo->cantidad_disponible = $insumo->cantidadDisponible;
        $modelo->unidad_medida = $insumo->unidadMedida;
        $modelo->precio_por_unidad = $insumo->precioPorUnidad;
        $modelo->stock_minimo = $insumo->stockMinimo;
        $modelo->activo = $insumo->activo;
        $modelo->fecha_ingreso = $insumo->fechaIngreso;
        $modelo->origen_ingreso = $insumo->origenIngreso;
        $modelo->save();
    }

    public function buscarPorId(string $id): ?InsumoLacteoDominio
    {
        $modelo = InsumoLacteoEloquent::find($id);

        return $modelo === null ? null : $this->aDominio($modelo);
    }

    public function listarTodos(): array
    {
        return InsumoLacteoEloquent::orderBy('nombre_insumo')
            ->get()
            ->map(fn (InsumoLacteoEloquent $m) => $this->aDominio($m))
            ->all();
    }

    private function aDominio(InsumoLacteoEloquent $modelo): InsumoLacteoDominio
    {
        return new InsumoLacteoDominio(
            id: $modelo->id,
            nombreInsumo: $modelo->nombre_insumo,
            cantidadDisponible: $modelo->cantidad_disponible,
            unidadMedida: $modelo->unidad_medida,
            precioPorUnidad: $modelo->precio_por_unidad,
            stockMinimo: $modelo->stock_minimo,
            activo: $modelo->activo,
            fechaIngreso: $modelo->fecha_ingreso->toDateTimeImmutable(),
            origenIngreso: $modelo->origen_ingreso,
        );
    }
}
