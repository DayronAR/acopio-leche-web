<?php

declare(strict_types=1);

namespace App\Domain\Enums;

/**
 * Rol con el que un usuario inicia sesión (RF-01).
 * Traducido 1:1 desde domain/model/RolUsuario.kt de la app móvil.
 */
enum RolUsuario: string
{
    case ACOPIADOR = 'ACOPIADOR';
    case ADMINISTRADOR = 'ADMINISTRADOR';
    case ENCARGADO_PAGOS = 'ENCARGADO_PAGOS';
    case PRODUCTOR_LACTEOS = 'PRODUCTOR_LACTEOS';
    case PRODUCTOR = 'PRODUCTOR';

    /** Etiqueta legible en español. Presentación pura, no es una regla de negocio. */
    public function etiqueta(): string
    {
        return match ($this) {
            self::ACOPIADOR => 'Acopiador',
            self::ADMINISTRADOR => 'Administrador',
            self::ENCARGADO_PAGOS => 'Encargado de pagos',
            self::PRODUCTOR_LACTEOS => 'Productor de lácteos',
            self::PRODUCTOR => 'Productor',
        };
    }
}
