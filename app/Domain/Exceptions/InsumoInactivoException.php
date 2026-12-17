<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

/**
 * Bloquea usar un insumo dado de baja en un lugar nuevo: como ingrediente de una receta que
 * queda activa (GuardarReceta, CambiarEstadoReceta al reactivar) o en una producción
 * (RegistrarProduccionDerivado, cinturón y tirantes por si algo elude las dos anteriores).
 */
final class InsumoInactivoException extends \DomainException
{
    /** @param list<string> $nombresInsumos */
    public function __construct(
        public readonly array $nombresInsumos,
    ) {
        $nombres = implode(', ', $this->nombresInsumos);

        parent::__construct("No se puede continuar: el/los insumo(s) dado(s) de baja no se pueden usar: {$nombres}.");
    }
}
