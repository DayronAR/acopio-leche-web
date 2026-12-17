<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\UbicacionProveedor;

interface UbicacionProveedorRepositorio
{
    public function guardar(UbicacionProveedor $ubicacion): void;

    public function buscarPorId(string $id): ?UbicacionProveedor;

    /** @return list<UbicacionProveedor> */
    public function listarPorProveedor(string $proveedorId): array;

    /** @return list<UbicacionProveedor> */
    public function listarActivasPorProveedor(string $proveedorId): array;

    public function buscarActualDeProveedor(string $proveedorId): ?UbicacionProveedor;
}
