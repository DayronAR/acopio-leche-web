<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

/**
 * RN-04: un proveedor entrega una sola vez por día. La app ya lo impide en el celular, pero dos
 * acopiadores (o el mismo con dos celulares) pueden registrar al mismo productor sin señal; el
 * servidor rechaza la segunda. Cancelar la primera es la forma de corregir un registro equivocado.
 */
final class EntregaYaRegistradaEnElDiaException extends \DomainException
{
    public function __construct(string $fecha)
    {
        parent::__construct("Este productor ya tiene una entrega registrada el {$fecha}: solo se admite una por día. Si la otra está mal, cancélala primero.");
    }
}
