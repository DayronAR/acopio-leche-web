<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

/**
 * Bloquea EliminarAcopiador cuando el acopiador ya tiene rutas o entregas: borrarlo dejaría
 * rutas sin responsable y entregas sin quién las recogió, así que se conserva su historial.
 */
final class AcopiadorConHistorialException extends \DomainException
{
    public function __construct(
        public readonly string $nombre,
        public readonly int $rutas,
        public readonly int $entregas,
    ) {
        $partes = array_filter([
            $rutas > 0 ? "{$rutas} ruta(s)" : null,
            $entregas > 0 ? "{$entregas} entrega(s)" : null,
        ]);
        $detalle = $partes === [] ? 'movimientos' : implode(' y ', $partes);

        parent::__construct("No se puede eliminar a «{$nombre}»: ya tiene {$detalle} registradas. Se conserva para no perder el historial.");
    }
}
