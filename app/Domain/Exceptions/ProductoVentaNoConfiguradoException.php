<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

/** Bloquea vender un ProductoVenta que sigue PENDIENTE_CONFIGURACION (sin vínculo o sin precios). */
final class ProductoVentaNoConfiguradoException extends \DomainException
{
    public function __construct(string $nombreProducto)
    {
        parent::__construct("«{$nombreProducto}» todavía no está configurado para la venta (falta vincularlo o fijar sus precios).");
    }
}
