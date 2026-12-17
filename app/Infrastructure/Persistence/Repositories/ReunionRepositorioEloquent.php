<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Repositories\ReunionRepositorio;
use App\Domain\Reunion as ReunionDominio;
use App\Infrastructure\Persistence\Eloquent\Reunion as ReunionEloquent;

final class ReunionRepositorioEloquent implements ReunionRepositorio
{
    public function guardar(ReunionDominio $reunion): void
    {
        $modelo = ReunionEloquent::find($reunion->id) ?? new ReunionEloquent();

        $modelo->id = $reunion->id;
        $modelo->tipo = $reunion->tipo;
        $modelo->tema = $reunion->tema;
        $modelo->fecha = $reunion->fecha;
        $modelo->hora_inicio_minutos = $reunion->horaInicioMinutos;
        $modelo->hora_fin_minutos = $reunion->horaFinMinutos;
        $modelo->lugar = $reunion->lugar;
        $modelo->save();
    }

    public function buscarPorId(string $id): ?ReunionDominio
    {
        $modelo = ReunionEloquent::find($id);

        return $modelo === null ? null : $this->aDominio($modelo);
    }

    public function listarTodas(): array
    {
        return ReunionEloquent::orderBy('fecha', 'desc')
            ->get()
            ->map(fn (ReunionEloquent $m) => $this->aDominio($m))
            ->all();
    }

    private function aDominio(ReunionEloquent $modelo): ReunionDominio
    {
        return new ReunionDominio(
            id: $modelo->id,
            tipo: $modelo->tipo,
            tema: $modelo->tema,
            fecha: $modelo->fecha->toDateTimeImmutable(),
            horaInicioMinutos: $modelo->hora_inicio_minutos,
            horaFinMinutos: $modelo->hora_fin_minutos,
            lugar: $modelo->lugar,
        );
    }
}
