<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Receta;

interface RecetaRepositorio
{
    public function guardar(Receta $receta): void;

    public function buscarPorId(string $id): ?Receta;

    /** @return list<Receta> */
    public function listarTodas(): array;

    /** @return list<Receta> recetas ACTIVAS que tienen a $insumoId como ingrediente (ver DarDeBajaInsumo). */
    public function listarActivasQueUsanInsumo(string $insumoId): array;
}
