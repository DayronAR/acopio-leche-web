<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\EventoEstadoInsumo;

/** Append-only: sin listar/editar porque nada del dominio los necesita — la auditoría los consulta directo por Eloquent (ver App\Livewire\Auditoria\Index, mismo patrón que Entrega/PagoEntrega). */
interface EventoEstadoInsumoRepositorio
{
    public function guardar(EventoEstadoInsumo $evento): void;
}
