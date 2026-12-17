<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\TipoMovimiento\TipoMovimiento;

/**
 * Un movimiento de stock de un insumo: entra (compra), sale (consumo de una producción) o se
 * revierte (se anuló la producción que lo consumió). Es el historial que responde "qué entró,
 * qué salió y por qué producción salió" — entidad nueva de control de inventario (Fase 5
 * ampliada), no traducida desde la app móvil.
 *
 * $cantidad siempre es positiva; la dirección (suma o resta de stock) la decide $tipo, igual
 * que EstadoEntrega decide el comportamiento de una Entrega sin que Entrega misma lo sepa.
 */
final readonly class MovimientoInsumo
{
    public function __construct(
        public string $id,
        public string $insumoId,
        public float $cantidad,
        public TipoMovimiento $tipo,
        public \DateTimeImmutable $fecha,
    ) {
        if ($this->cantidad <= 0) {
            throw new \InvalidArgumentException('La cantidad de un movimiento de insumo debe ser mayor a cero');
        }
    }
}
