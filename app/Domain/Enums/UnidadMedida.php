<?php

declare(strict_types=1);

namespace App\Domain\Enums;

/**
 * Unidad en la que se mide el stock de un insumo lácteo (RF-XX, control de inventario y
 * recetas). No traducido desde la app móvil: es una entidad nueva de la web (Fase 5 ampliada).
 */
enum UnidadMedida: string
{
    case KILOGRAMO = 'KILOGRAMO';
    case LITRO = 'LITRO';
    case GRAMO = 'GRAMO';
    case UNIDAD = 'UNIDAD';

    public function etiqueta(): string
    {
        return match ($this) {
            self::KILOGRAMO => 'Kilogramo',
            self::LITRO => 'Litro',
            self::GRAMO => 'Gramo',
            self::UNIDAD => 'Unidad',
        };
    }

    /** Abreviatura para tablas y fichas (kg, L, g, u.). */
    public function abreviatura(): string
    {
        return match ($this) {
            self::KILOGRAMO => 'kg',
            self::LITRO => 'L',
            self::GRAMO => 'g',
            self::UNIDAD => 'u.',
        };
    }
}
