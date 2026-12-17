<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\CentroAcopio as CentroAcopioDominio;
use App\Domain\Repositories\CentroAcopioRepositorio;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio as CentroAcopioEloquent;

final class CentroAcopioRepositorioEloquent implements CentroAcopioRepositorio
{
    public function guardar(CentroAcopioDominio $centro): void
    {
        $modelo = CentroAcopioEloquent::find($centro->id) ?? new CentroAcopioEloquent;

        $modelo->id = $centro->id;
        $modelo->nombre = $centro->nombre;
        $modelo->ubicacion = $centro->ubicacion;
        $modelo->capacidad_litros_dia = $centro->capacidadLitrosDia;
        $modelo->activo = $centro->activo;
        $modelo->capacidad_tanque_litros = $centro->capacidadTanqueLitros;
        $modelo->tipo_centro = $centro->tipoCentro;
        $modelo->latitud = $centro->latitud;
        $modelo->longitud = $centro->longitud;
        $modelo->save();
    }

    public function buscarPorId(string $id): ?CentroAcopioDominio
    {
        $modelo = CentroAcopioEloquent::find($id);

        return $modelo === null ? null : $this->aDominio($modelo);
    }

    public function listarTodos(): array
    {
        return CentroAcopioEloquent::orderBy('nombre')
            ->get()
            ->map(fn (CentroAcopioEloquent $m) => $this->aDominio($m))
            ->all();
    }

    private function aDominio(CentroAcopioEloquent $modelo): CentroAcopioDominio
    {
        return new CentroAcopioDominio(
            id: $modelo->id,
            nombre: $modelo->nombre,
            ubicacion: $modelo->ubicacion,
            capacidadLitrosDia: (float) $modelo->capacidad_litros_dia,
            activo: (bool) $modelo->activo,
            capacidadTanqueLitros: (float) $modelo->capacidad_tanque_litros,
            tipoCentro: $modelo->tipo_centro,
            latitud: $modelo->latitud === null ? null : (float) $modelo->latitud,
            longitud: $modelo->longitud === null ? null : (float) $modelo->longitud,
        );
    }
}
