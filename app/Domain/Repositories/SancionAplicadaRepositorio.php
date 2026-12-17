<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\SancionAplicada\SancionAplicada;

interface SancionAplicadaRepositorio
{
    public function guardar(SancionAplicada $sancion): void;

    /** Cuántas veces se le detectó adulteración antes (de cualquier tipo), para RN-11. */
    public function contarAdulteracionesPrevias(string $proveedorId): int;

    /** @return list<SancionAplicada> */
    public function listarPorProveedor(string $proveedorId): array;
}
