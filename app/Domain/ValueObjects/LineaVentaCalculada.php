<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

use App\Domain\Enums\TipoAfectacionIgv;
use App\Domain\Enums\TipoPrecioVenta;

/**
 * EXTENSIÓN PROPUESTA (Fase 3, pendiente de validar con el interesado): una línea del cálculo de
 * una venta ANTES de confirmarla — precio aplicado según la cantidad, subtotal y si el stock
 * disponible alcanza. La usan tanto la vista previa del formulario de Ventas como RegistrarVenta
 * (App\Application\Ventas\CalcularLineasVenta), para no tener dos fórmulas que puedan divergir —
 * mismo criterio que RequerimientoInsumo/CalcularConsumoProduccion.
 */
final readonly class LineaVentaCalculada
{
    public function __construct(
        public string $productoVentaId,
        public string $nombreProducto,
        public int $cantidad,
        public float $precioAplicado,
        public TipoPrecioVenta $tipoPrecio,
        public float $subtotal,
        public int $cantidadDisponible,
        public TipoAfectacionIgv $tipoAfectacionIgv,
        public float $tasaIgv,
    ) {}

    public function alcanza(): bool
    {
        return $this->cantidadDisponible >= $this->cantidad;
    }

    public function cantidadFaltante(): int
    {
        return max(0, $this->cantidad - $this->cantidadDisponible);
    }
}
