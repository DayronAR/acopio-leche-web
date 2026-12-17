<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): una línea de Compra —
 * cuánto de qué insumo, a qué costo unitario. `subtotal` se congela al momento de comprar
 * (cantidad × costoUnitario), mismo criterio que VentaLinea/LineaCompra: un cambio posterior del
 * costo promedio del insumo nunca altera una compra ya registrada.
 */
final readonly class LineaCompra
{
    public function __construct(
        public string $id,
        public string $insumoId,
        public float $cantidad,
        public float $costoUnitario,
        public float $subtotal,
    ) {
        if ($this->cantidad <= 0) {
            throw new \InvalidArgumentException('La cantidad de una línea de compra debe ser mayor a cero');
        }

        if ($this->costoUnitario <= 0) {
            throw new \InvalidArgumentException('El costo unitario de una línea de compra debe ser mayor a cero');
        }

        if ($this->subtotal <= 0) {
            throw new \InvalidArgumentException('El subtotal de una línea de compra debe ser mayor a cero');
        }
    }
}
