<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Enums\CalificacionProveedor;
use App\Domain\ValueObjects\Sector;

/**
 * Traducido desde `data class Proveedor` de Proveedor.kt.
 *
 * numeroVacas, calificacion y activo son EXTENSIÓN PROPUESTA — pendiente de validar con el
 * interesado. `activo` es necesaria para RN-11/RN-12 (retiro del padrón por adulteración):
 * un proveedor retirado no puede seguir generando entregas nuevas, pero conserva su historial
 * (mismo patrón que CentroAcopio::activo — no se borra físicamente).
 */
final readonly class Proveedor
{
    public function __construct(
        public string $id,
        public string $nombre,
        public string $documento,
        public string $telefono,
        public string $sector,
        public bool $entregaDirectaEnPlanta,
        public int $numeroVacas,
        public CalificacionProveedor $calificacion,
        public bool $activo = true,
    ) {
        if (!Sector::esValido($this->sector)) {
            throw new \InvalidArgumentException("Sector inválido: {$this->sector}");
        }
    }
}
