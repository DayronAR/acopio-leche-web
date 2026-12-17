<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Acopiador as AcopiadorDominio;
use App\Domain\Repositories\AcopiadorRepositorio;
use App\Infrastructure\Persistence\Eloquent\Acopiador as AcopiadorEloquent;

final class AcopiadorRepositorioEloquent implements AcopiadorRepositorio
{
    public function guardar(AcopiadorDominio $acopiador): void
    {
        $modelo = AcopiadorEloquent::find($acopiador->id) ?? new AcopiadorEloquent;

        $modelo->id = $acopiador->id;
        $modelo->nombre = $acopiador->nombre;
        $modelo->centro_acopio_id = $acopiador->centroAcopioId;
        $modelo->vehiculo = $acopiador->vehiculo;
        $modelo->sectores_asignados = $acopiador->sectoresAsignados;
        $modelo->punto_partida_latitud = $acopiador->puntoPartidaLatitud;
        $modelo->punto_partida_longitud = $acopiador->puntoPartidaLongitud;
        $modelo->save();
    }

    public function buscarPorId(string $id): ?AcopiadorDominio
    {
        $modelo = AcopiadorEloquent::find($id);

        return $modelo === null ? null : $this->aDominio($modelo);
    }

    public function listarTodos(): array
    {
        return AcopiadorEloquent::orderBy('nombre')
            ->get()
            ->map(fn (AcopiadorEloquent $m) => $this->aDominio($m))
            ->all();
    }

    private function aDominio(AcopiadorEloquent $modelo): AcopiadorDominio
    {
        return new AcopiadorDominio(
            id: $modelo->id,
            nombre: $modelo->nombre,
            centroAcopioId: $modelo->centro_acopio_id,
            vehiculo: $modelo->vehiculo,
            sectoresAsignados: $modelo->sectores_asignados ?? [],
            puntoPartidaLatitud: $modelo->punto_partida_latitud === null ? null : (float) $modelo->punto_partida_latitud,
            puntoPartidaLongitud: $modelo->punto_partida_longitud === null ? null : (float) $modelo->punto_partida_longitud,
        );
    }
}
