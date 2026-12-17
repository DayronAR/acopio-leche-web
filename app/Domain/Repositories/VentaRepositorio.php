<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Venta;

interface VentaRepositorio
{
    public function guardar(Venta $venta): void;

    public function buscarPorId(string $id): ?Venta;

    /** @return list<Venta> */
    public function listarTodas(): array;
}
