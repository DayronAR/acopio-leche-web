<?php

declare(strict_types=1);

namespace App\Domain\Enums;

/**
 * EXTENSIÓN PROPUESTA (Fase 2/3, pendiente de validar con el interesado): qué originó un
 * movimiento de stock de un ProductoVenta con origen=RECETA (ver App\Domain\MovimientoProductoVenta).
 * Enum simple, no una jerarquía como TipoMovimiento de insumos: los cuatro casos comparten
 * exactamente la misma forma (cantidad + produccionDerivadoId o ventaId opcional, nunca ambos),
 * a diferencia de Ingreso/Consumo/Reversion que sí difieren en campos.
 */
enum TipoMovimientoProducto: string
{
    case PRODUCCION = 'PRODUCCION';
    case REVERSION_PRODUCCION = 'REVERSION_PRODUCCION';
    case VENTA = 'VENTA';
    case REVERSION_VENTA = 'REVERSION_VENTA';

    public function etiqueta(): string
    {
        return match ($this) {
            self::PRODUCCION => 'Producción',
            self::REVERSION_PRODUCCION => 'Reversión de producción anulada',
            self::VENTA => 'Venta',
            self::REVERSION_VENTA => 'Reversión de venta anulada',
        };
    }
}
