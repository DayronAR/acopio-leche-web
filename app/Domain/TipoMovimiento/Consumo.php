<?php

declare(strict_types=1);

namespace App\Domain\TipoMovimiento;

/**
 * Salida de stock porque una línea de producción (una receta dentro de la producción del día,
 * ver App\Domain\DetalleProduccionDerivado) usó ese insumo. Referenciado a la línea, no a la
 * cabecera: la anulación es receta por receta, y revertir una sola línea necesita distinguir
 * sus movimientos de los de las demás líneas de la misma producción.
 */
final readonly class Consumo implements TipoMovimiento
{
    public function __construct(
        public string $detalleProduccionDerivadoId,
    ) {}
}
