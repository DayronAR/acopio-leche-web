<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

/**
 * Bloquea DarDeBajaInsumo cuando el insumo es ingrediente de alguna receta ACTIVA: primero hay
 * que desactivar esa(s) receta(s) o quitarle el ingrediente, para que una receta activa nunca
 * pueda quedar referenciando un insumo inexistente en los selectores.
 */
final class InsumoEnRecetasActivasException extends \DomainException
{
    /** @param list<string> $nombresRecetas */
    public function __construct(
        public readonly array $nombresRecetas,
    ) {
        $nombres = implode(', ', $this->nombresRecetas);

        parent::__construct("No se puede dar de baja: el insumo se usa en la(s) receta(s) activa(s): {$nombres}.");
    }
}
