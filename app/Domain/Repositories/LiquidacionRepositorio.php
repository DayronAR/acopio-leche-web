<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Liquidacion;

interface LiquidacionRepositorio
{
    public function guardar(Liquidacion $liquidacion): void;

    public function buscarPorId(string $id): ?Liquidacion;

    public function buscarPorProveedorYSemana(string $proveedorId, \DateTimeImmutable $semanaInicio): ?Liquidacion;

    /** @return list<Liquidacion> */
    public function listarPorSemana(\DateTimeImmutable $semanaInicio): array;
}
