<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

/** Excepción genérica de "no encontrado" para evitar una clase por cada entidad del dominio. */
final class RegistroNoEncontradoException extends \DomainException
{
    public function __construct(string $entidad, string $id)
    {
        parent::__construct("No existe {$entidad} con id «{$id}».");
    }
}
