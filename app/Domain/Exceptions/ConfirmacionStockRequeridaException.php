<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

use App\Domain\Enums\UnidadMedida;

/**
 * DarDeBajaInsumo la lanza cuando el insumo tiene stock > 0 y no llegó `confirmarConStock`: la
 * UI debe mostrar la cantidad y unidad exactas y pedir una segunda confirmación explícita, nunca
 * generar un movimiento de ajuste automático para "vaciar" el stock.
 */
final class ConfirmacionStockRequeridaException extends \DomainException
{
    public function __construct(
        public readonly float $cantidadDisponible,
        public readonly UnidadMedida $unidadMedida,
    ) {
        parent::__construct("El insumo tiene {$cantidadDisponible} {$unidadMedida->abreviatura()} en stock: confirma la baja explícitamente.");
    }
}
