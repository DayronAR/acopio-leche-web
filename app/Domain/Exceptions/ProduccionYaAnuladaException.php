<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

/** La anulación es receta por receta (ver App\Domain\DetalleProduccionDerivado), así que $detalleId identifica la línea, no la producción entera. */
final class ProduccionYaAnuladaException extends \DomainException
{
    public function __construct(string $detalleId)
    {
        parent::__construct("Esta receta de la producción («{$detalleId}») ya está anulada.");
    }
}
