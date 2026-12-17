<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\ProductoVenta;

interface ProductoVentaRepositorio
{
    public function guardar(ProductoVenta $producto): void;

    public function buscarPorId(string $id): ?ProductoVenta;

    public function buscarPorRecetaId(string $recetaId): ?ProductoVenta;

    /** @return list<ProductoVenta> */
    public function listarTodos(): array;
}
