<?php

declare(strict_types=1);

namespace App\Application\Entregas;

use App\Domain\Entrega;

/**
 * Resultado de SubirEntregaDeCampo: la entrega tal como quedó guardada en el servidor y si lo
 * que mandó la app se aplicó (`true`) o se conservó lo que el servidor ya tenía (`false`).
 */
final readonly class ResultadoSubidaEntrega
{
    public function __construct(
        public Entrega $entrega,
        public bool $aplicada,
    ) {}
}
