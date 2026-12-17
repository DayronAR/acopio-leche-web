<?php

declare(strict_types=1);

namespace App\Domain\TipoMovimiento;

/**
 * Compra de insumo: entra cantidad al stock y ese precio pasa a ser el precio vigente del
 * insumo (InsumoLacteo::precioPorUnidad). $notas es libre (proveedor, comprobante) — no es
 * una regla de negocio, solo contexto para quien revise el historial.
 */
final readonly class Ingreso implements TipoMovimiento
{
    public function __construct(
        public float $precioUnitario,
        public ?string $notas = null,
    ) {
        if ($this->precioUnitario <= 0) {
            throw new \InvalidArgumentException('El precio unitario de un ingreso debe ser mayor a cero');
        }
    }
}
