<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class UsuarioNoEncontradoException extends \DomainException
{
    public function __construct(string $id)
    {
        parent::__construct("No existe un usuario con id «{$id}».");
    }
}
