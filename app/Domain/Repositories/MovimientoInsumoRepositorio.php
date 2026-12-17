<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\MovimientoInsumo;

interface MovimientoInsumoRepositorio
{
    public function guardar(MovimientoInsumo $movimiento): void;

    /** @return list<MovimientoInsumo> historial de un insumo, más reciente primero */
    public function listarPorInsumo(string $insumoId): array;
}
