<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\MovimientoProductoVenta;

interface MovimientoProductoVentaRepositorio
{
    public function guardar(MovimientoProductoVenta $movimiento): void;

    /** Si la producción ya le sumó stock a este producto (tiene su movimiento PRODUCCION). */
    public function produccionYaSumoStock(string $productoVentaId, string $produccionDerivadoId): bool;
}
