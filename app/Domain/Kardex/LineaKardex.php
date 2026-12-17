<?php

declare(strict_types=1);

namespace App\Domain\Kardex;

/** Una fila del kardex valorizado: el movimiento y cómo queda el saldo después de él. */
final readonly class LineaKardex
{
    public function __construct(
        public \DateTimeImmutable $fecha,
        public string $concepto,
        public ?string $referencia,
        public float $entradaCantidad,
        public float $entradaCostoUnitario,
        public float $entradaTotal,
        public float $salidaCantidad,
        public float $salidaCostoUnitario,
        public float $salidaTotal,
        public float $saldoCantidad,
        public float $saldoCostoUnitario,
        public float $saldoTotal,
    ) {}
}
