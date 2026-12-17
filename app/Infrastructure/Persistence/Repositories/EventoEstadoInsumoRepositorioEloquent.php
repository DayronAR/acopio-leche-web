<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\EventoEstadoInsumo as EventoEstadoInsumoDominio;
use App\Domain\Repositories\EventoEstadoInsumoRepositorio;
use App\Infrastructure\Persistence\Eloquent\EventoEstadoInsumo as EventoEstadoInsumoEloquent;

final class EventoEstadoInsumoRepositorioEloquent implements EventoEstadoInsumoRepositorio
{
    public function guardar(EventoEstadoInsumoDominio $evento): void
    {
        $modelo = new EventoEstadoInsumoEloquent;
        $modelo->id = $evento->id;
        $modelo->insumo_id = $evento->insumoId;
        $modelo->tipo = $evento->tipo;
        $modelo->usuario_id = $evento->usuarioId;
        $modelo->fecha = $evento->fecha;
        $modelo->save();
    }
}
