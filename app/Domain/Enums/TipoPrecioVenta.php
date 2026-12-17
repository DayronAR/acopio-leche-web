<?php

declare(strict_types=1);

namespace App\Domain\Enums;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): qué precio de
 * ProductoVenta se aplicó a una cantidad vendida (ver App\Domain\ValueObjects\PrecioAplicado).
 * La Fase 3 (Ventas) guardará este tipo en cada línea, junto con el precio copiado, para que un
 * cambio de precio posterior nunca altere una venta ya registrada.
 */
enum TipoPrecioVenta: string
{
    case UNITARIO = 'UNITARIO';
    case MAYORISTA = 'MAYORISTA';

    public function etiqueta(): string
    {
        return match ($this) {
            self::UNITARIO => 'Unitario',
            self::MAYORISTA => 'Mayorista',
        };
    }
}
