<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class CompraYaAnuladaException extends \DomainException
{
    public function __construct(string $id)
    {
        parent::__construct("La compra «{$id}» ya está anulada.");
    }
}
