<?php

declare(strict_types=1);

namespace App\Application\Precios;

use App\Domain\Exceptions\PrecioNoVigenteException;
use App\Domain\PrecioTemporada;
use App\Domain\Repositories\PrecioTemporadaRepositorio;

/**
 * "El pago de una entrega usa el precio vigente EN LA FECHA DE ESA ENTREGA, no el actual. Si
 * una entrega cae en una fecha sin precio vigente, debe fallar de forma visible" — regla
 * confirmada explícitamente para este proyecto. Nunca asume un precio por defecto.
 */
final readonly class ObtenerPrecioVigente
{
    public function __construct(
        private PrecioTemporadaRepositorio $precios,
    ) {}

    public function ejecutar(\DateTimeImmutable $fecha): PrecioTemporada
    {
        $precio = $this->precios->buscarVigenteEn($fecha);

        if ($precio === null) {
            throw new PrecioNoVigenteException($fecha);
        }

        return $precio;
    }
}
