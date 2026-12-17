<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Acopiador;

interface AcopiadorRepositorio
{
    public function guardar(Acopiador $acopiador): void;

    public function buscarPorId(string $id): ?Acopiador;

    /** @return list<Acopiador> */
    public function listarTodos(): array;
}
