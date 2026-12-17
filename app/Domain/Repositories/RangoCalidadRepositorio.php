<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\RangoCalidad;

interface RangoCalidadRepositorio
{
    /** @return list<RangoCalidad> */
    public function listarTodos(): array;

    public function guardar(RangoCalidad $rango): void;
}
