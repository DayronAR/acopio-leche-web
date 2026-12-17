<?php

declare(strict_types=1);

namespace App\Domain\Enums;

/**
 * De dónde puede entrar stock nuevo a un insumo. Fijo desde que se crea el insumo, nunca
 * editable:
 * - COMPRA: entra por la sección Compras, con comprobante.
 * - ACOPIO: entra por RegistrarIngresoDesdeAcopio (la leche, que viene del acopio de
 *   proveedores de leche, no se "compra" con comprobante).
 */
enum OrigenIngresoInsumo: string
{
    case COMPRA = 'COMPRA';
    case ACOPIO = 'ACOPIO';

    public function etiqueta(): string
    {
        return match ($this) {
            self::COMPRA => 'Compra',
            self::ACOPIO => 'Acopio',
        };
    }
}
