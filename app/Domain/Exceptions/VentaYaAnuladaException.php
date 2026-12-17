<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class VentaYaAnuladaException extends \DomainException
{
    public function __construct(string $id)
    {
        parent::__construct("La venta «{$id}» ya está anulada.");
    }
}
