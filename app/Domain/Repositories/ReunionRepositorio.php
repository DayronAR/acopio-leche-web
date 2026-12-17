<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Reunion;

interface ReunionRepositorio
{
    public function guardar(Reunion $reunion): void;

    public function buscarPorId(string $id): ?Reunion;

    /** @return list<Reunion> */
    public function listarTodas(): array;
}
