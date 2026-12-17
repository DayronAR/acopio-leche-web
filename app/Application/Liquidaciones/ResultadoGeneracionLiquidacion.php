<?php

declare(strict_types=1);

namespace App\Application\Liquidaciones;

use App\Domain\Liquidacion;

/** Resultado por proveedor al generar liquidaciones en lote: éxito o error, nunca silencioso. */
final readonly class ResultadoGeneracionLiquidacion
{
    private function __construct(
        public string $proveedorId,
        public ?Liquidacion $liquidacion,
        public ?string $error,
    ) {}

    public static function exito(string $proveedorId, Liquidacion $liquidacion): self
    {
        return new self($proveedorId, $liquidacion, null);
    }

    public static function fallo(string $proveedorId, string $error): self
    {
        return new self($proveedorId, null, $error);
    }

    public function fueExitoso(): bool
    {
        return $this->liquidacion !== null;
    }
}
