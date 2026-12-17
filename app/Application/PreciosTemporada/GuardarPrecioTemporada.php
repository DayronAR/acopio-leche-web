<?php

declare(strict_types=1);

namespace App\Application\PreciosTemporada;

use App\Domain\PrecioTemporada;
use App\Domain\Repositories\PrecioTemporadaRepositorio;
use Illuminate\Support\Str;

final readonly class GuardarPrecioTemporada
{
    public function __construct(
        private PrecioTemporadaRepositorio $precios,
    ) {}

    public function ejecutar(
        ?string $id,
        string $nombreTemporada,
        \DateTimeImmutable $fechaInicio,
        \DateTimeImmutable $fechaFin,
        float $precioPorLitro,
        string $actualizadoPor,
    ): PrecioTemporada {
        $precio = new PrecioTemporada(
            id: $id ?? (string) Str::uuid(),
            nombreTemporada: $nombreTemporada,
            fechaInicio: $fechaInicio,
            fechaFin: $fechaFin,
            precioPorLitro: $precioPorLitro,
            actualizadoPor: $actualizadoPor,
        );

        $this->precios->guardar($precio);

        return $precio;
    }
}
