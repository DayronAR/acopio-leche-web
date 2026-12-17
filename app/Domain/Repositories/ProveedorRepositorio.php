<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Proveedor;

interface ProveedorRepositorio
{
    public function guardar(Proveedor $proveedor): void;

    public function buscarPorId(string $id): ?Proveedor;

    /** @return list<Proveedor> */
    public function listarTodos(): array;
}
