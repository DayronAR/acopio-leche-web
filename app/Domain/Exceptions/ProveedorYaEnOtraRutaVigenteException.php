<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

use App\Domain\ValueObjects\OcupacionProveedorRuta;

/**
 * Bloquea GuardarRutaAcopio cuando algún proveedor de la lista ya está en OTRA ruta EN_CURSO —
 * regla confirmada por el usuario: GLOBAL, sin importar fecha ni acopiador (reemplaza la
 * variante "misma fecha" de la Fase 1). Carga el detalle completo (no solo el primero) para que
 * el mensaje/pantalla pueda nombrar cada ruta y acopiador en conflicto.
 */
final class ProveedorYaEnOtraRutaVigenteException extends \DomainException
{
    /** @param list<OcupacionProveedorRuta> $ocupaciones */
    public function __construct(
        public readonly array $ocupaciones,
    ) {
        $detalle = implode('; ', array_map(
            fn (OcupacionProveedorRuta $o) => "{$o->nombreProveedor} ya está en la ruta «{$o->nombreRuta}» del acopiador {$o->nombreAcopiador}",
            $this->ocupaciones,
        ));

        parent::__construct("No se puede guardar: {$detalle}.");
    }
}
