<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\PrecioTemporada as PrecioTemporadaDominio;
use App\Domain\Repositories\PrecioTemporadaRepositorio;
use App\Infrastructure\Persistence\Eloquent\PrecioTemporada as PrecioTemporadaEloquent;

final class PrecioTemporadaRepositorioEloquent implements PrecioTemporadaRepositorio
{
    public function guardar(PrecioTemporadaDominio $precio): void
    {
        $modelo = PrecioTemporadaEloquent::find($precio->id) ?? new PrecioTemporadaEloquent();

        $modelo->id = $precio->id;
        $modelo->nombre_temporada = $precio->nombreTemporada;
        $modelo->fecha_inicio = $precio->fechaInicio;
        $modelo->fecha_fin = $precio->fechaFin;
        $modelo->precio_por_litro = $precio->precioPorLitro;
        $modelo->actualizado_por = $precio->actualizadoPor;
        $modelo->save();
    }

    public function buscarPorId(string $id): ?PrecioTemporadaDominio
    {
        $modelo = PrecioTemporadaEloquent::find($id);

        return $modelo === null ? null : $this->aDominio($modelo);
    }

    public function listarTodos(): array
    {
        return PrecioTemporadaEloquent::orderBy('fecha_inicio', 'desc')
            ->get()
            ->map(fn (PrecioTemporadaEloquent $m) => $this->aDominio($m))
            ->all();
    }

    public function buscarVigenteEn(\DateTimeImmutable $fecha): ?PrecioTemporadaDominio
    {
        $modelo = PrecioTemporadaEloquent::whereDate('fecha_inicio', '<=', $fecha->format('Y-m-d'))
            ->whereDate('fecha_fin', '>=', $fecha->format('Y-m-d'))
            ->orderBy('fecha_inicio', 'desc')
            ->first();

        return $modelo === null ? null : $this->aDominio($modelo);
    }

    private function aDominio(PrecioTemporadaEloquent $modelo): PrecioTemporadaDominio
    {
        return new PrecioTemporadaDominio(
            id: $modelo->id,
            nombreTemporada: $modelo->nombre_temporada,
            fechaInicio: $modelo->fecha_inicio->toDateTimeImmutable(),
            fechaFin: $modelo->fecha_fin->toDateTimeImmutable(),
            precioPorLitro: $modelo->precio_por_litro,
            actualizadoPor: $modelo->actualizado_por,
        );
    }
}
