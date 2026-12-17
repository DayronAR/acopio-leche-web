<?php

declare(strict_types=1);

namespace App\Domain\Kardex;

/**
 * Un movimiento de stock de un insumo o producto, ya traducido para el kardex: si entra o sale,
 * cuánto y, si se conoce, a qué costo unitario (compras y producciones lo traen; consumos, ventas
 * y ajustes salen al costo promedio del momento).
 *
 * Una reversión vuelve al mismo costo que tuvo el movimiento que deshace: el original lo deja
 * guardado con `registraCostoComo` y la reversión lo pide con `usaCostoDe` (por ejemplo,
 * anular una venta devuelve las unidades al costo al que salieron, no al promedio de hoy).
 */
final readonly class MovimientoKardex
{
    public function __construct(
        public \DateTimeImmutable $fecha,
        public string $concepto,
        public ?string $referencia,
        public bool $esEntrada,
        public float $cantidad,
        public ?float $costoUnitario = null,
        public ?string $registraCostoComo = null,
        public ?string $usaCostoDe = null,
    ) {}
}
