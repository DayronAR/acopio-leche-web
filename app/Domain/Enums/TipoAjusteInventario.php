<?php

declare(strict_types=1);

namespace App\Domain\Enums;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): por qué se ajustó el
 * stock de un insumo a mano, fuera de compras/consumos/ventas normales — ver
 * App\Domain\TipoMovimiento\Ajuste.
 */
enum TipoAjusteInventario: string
{
    case MERMA = 'MERMA';
    case VENCIMIENTO = 'VENCIMIENTO';
    case CONTEO_FISICO = 'CONTEO_FISICO';

    public function etiqueta(): string
    {
        return match ($this) {
            self::MERMA => 'Merma',
            self::VENCIMIENTO => 'Vencimiento',
            self::CONTEO_FISICO => 'Conteo físico',
        };
    }
}
