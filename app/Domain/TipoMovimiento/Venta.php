<?php

declare(strict_types=1);

namespace App\Domain\TipoMovimiento;

/**
 * EXTENSIÓN PROPUESTA (Fase 2/3, pendiente de validar con el interesado): salida de stock de un
 * insumo porque se vendió directo (ej. leche fresca, ver App\Domain\ProductoVenta con
 * origen=INSUMO) — a diferencia de Consumo, no viene de una producción, sino de una Venta.
 */
final readonly class Venta implements TipoMovimiento
{
    public function __construct(
        public string $ventaId,
    ) {}
}
