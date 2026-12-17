<?php

declare(strict_types=1);

namespace App\Domain\Enums;

/**
 * Clasifica al asistente de una Reunion (proveedor o acopiador). No tiene relación con
 * RolUsuario (ese es el rol de inicio de sesión). Traducido desde TipoActor.kt.
 */
enum TipoActor: string
{
    case PROVEEDOR = 'PROVEEDOR';
    case ACOPIADOR = 'ACOPIADOR';
}
