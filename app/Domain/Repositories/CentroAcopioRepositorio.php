<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\CentroAcopio;

interface CentroAcopioRepositorio
{
    public function guardar(CentroAcopio $centro): void;

    public function buscarPorId(string $id): ?CentroAcopio;

    /** @return list<CentroAcopio> */
    public function listarTodos(): array;
}
