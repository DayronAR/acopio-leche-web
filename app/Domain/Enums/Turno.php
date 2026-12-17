<?php

declare(strict_types=1);

namespace App\Domain\Enums;

/**
 * Turno de acopio dentro del día. El campo `turno` de Entrega sí está confirmado en la Parte A
 * del dominio; el tipo concreto (enum en vez de texto libre) es una decisión de implementación,
 * igual que en la app móvil (ver Turno.kt): evita valores libres inconsistentes
 * ("mañana", "Mañana", "AM"...).
 */
enum Turno: string
{
    case MANANA = 'MANANA';
    case TARDE = 'TARDE';

    public static function deducirDeHora(int $hora): self
    {
        return $hora < 12 ? self::MANANA : self::TARDE;
    }
}
