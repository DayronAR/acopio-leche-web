<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\InsumoLacteo;

/**
 * Sin eliminar(): un insumo no se borra (tiene movimientos y puede estar en recetas), se
 * desactiva (InsumoLacteo::$activo) guardando la misma entidad con guardar().
 */
interface InsumoLacteoRepositorio
{
    public function guardar(InsumoLacteo $insumo): void;

    public function buscarPorId(string $id): ?InsumoLacteo;

    /** @return list<InsumoLacteo> */
    public function listarTodos(): array;
}
