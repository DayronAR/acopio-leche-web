<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Enums\TipoAfectacionIgv;
use App\Domain\Enums\TipoPrecioVenta;

/**
 * EXTENSIÓN PROPUESTA (Fase 3, pendiente de validar con el interesado): una línea de Venta —
 * cuántas unidades de qué ProductoVenta, con el precio y su tipo (unitario/mayorista) COPIADOS
 * en el momento de vender (ver App\Domain\ValueObjects\PrecioAplicado): un cambio de precio
 * posterior en ProductoVenta nunca altera una venta ya registrada.
 *
 * EXTENSIÓN PROPUESTA (Fase 4, pendiente de validar con el interesado): `tipoAfectacionIgv` y
 * `tasaIgv` también se congelan aquí (mismo criterio que el precio): un comprobante interno
 * necesita saber el desglose de IGV de esa venta EXACTA, no el que tenga el ProductoVenta hoy —
 * un cambio posterior de IGV en GuardarProductoVenta, o de la tasa vigente en
 * config('comprobantes.tasa_igv'), nunca debe alterar un comprobante ya emitido. `tasaIgv` es
 * siempre 0.0 para EXONERADO; para GRAVADO es la tasa vigente al momento de vender.
 */
final readonly class VentaLinea
{
    public function __construct(
        public string $id,
        public string $productoVentaId,
        public int $cantidad,
        public float $precioAplicado,
        public TipoPrecioVenta $tipoPrecio,
        public float $subtotal,
        public TipoAfectacionIgv $tipoAfectacionIgv,
        public float $tasaIgv,
    ) {
        if ($this->cantidad <= 0) {
            throw new \InvalidArgumentException('La cantidad de una línea de venta debe ser mayor a cero');
        }

        if ($this->precioAplicado <= 0) {
            throw new \InvalidArgumentException('El precio aplicado de una línea de venta debe ser mayor a cero');
        }

        if ($this->subtotal <= 0) {
            throw new \InvalidArgumentException('El subtotal de una línea de venta debe ser mayor a cero');
        }

        if ($this->tasaIgv < 0) {
            throw new \InvalidArgumentException('La tasa de IGV de una línea de venta no puede ser negativa');
        }

        if ($this->tipoAfectacionIgv === TipoAfectacionIgv::EXONERADO && $this->tasaIgv !== 0.0) {
            throw new \InvalidArgumentException('Una línea exonerada de IGV no puede tener una tasa distinta de cero');
        }
    }
}
