<?php

declare(strict_types=1);

namespace App\Domain\TipoMovimiento;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): repone el stock que una
 * línea de Compra había aportado, al anular esa compra — nunca borra ni toca el IngresoCompra
 * original, mismo criterio que Reversion/ReversionVenta.
 */
final readonly class ReversionCompra implements TipoMovimiento
{
    public function __construct(
        public string $compraId,
    ) {}
}
