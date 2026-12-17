<?php

declare(strict_types=1);

namespace App\Domain\TipoMovimiento;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): entra cantidad al stock
 * de un insumo por una línea de Compra — distinto del Ingreso genérico para poder diferenciarlo
 * en el kardex/auditoría (y para que AnularCompra sepa qué revertir).
 */
final readonly class IngresoCompra implements TipoMovimiento
{
    public function __construct(
        public string $compraId,
        public float $costoUnitario,
    ) {
        if ($this->costoUnitario <= 0) {
            throw new \InvalidArgumentException('El costo unitario de un ingreso por compra debe ser mayor a cero');
        }
    }
}
