<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class NombreUsuarioYaExisteException extends \DomainException
{
    public function __construct(string $nombreUsuario)
    {
        parent::__construct("Ya existe un usuario con el nombre de usuario «{$nombreUsuario}».");
    }
}
