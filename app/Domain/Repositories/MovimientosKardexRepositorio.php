<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Kardex\MovimientoKardex;

/** Los movimientos de stock de un artículo, traducidos para el kardex y ordenados por fecha. */
interface MovimientosKardexRepositorio
{
    /** @return list<MovimientoKardex> */
    public function deInsumo(string $insumoId): array;

    /** @return list<MovimientoKardex> */
    public function deProducto(string $productoVentaId): array;
}
