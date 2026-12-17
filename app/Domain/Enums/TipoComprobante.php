<?php

declare(strict_types=1);

namespace App\Domain\Enums;

/**
 * EXTENSIÓN PROPUESTA (Fase 4, pendiente de validar con el interesado): comprobante interno
 * emitido por una Venta (ver App\Domain\Venta) — NO es un comprobante tributario electrónico
 * (sin integración SUNAT), pero conserva la distinción boleta/factura de la venta real:
 * - BOLETA: cliente "varios" o identificado con DNI.
 * - FACTURA: cliente identificado con RUC.
 *
 * Cada tipo tiene una serie FIJA (un solo punto de venta, sin necesidad de series configurables)
 * — ver App\Domain\Repositories\SerieComprobanteRepositorio para el correlativo.
 */
enum TipoComprobante: string
{
    case BOLETA = 'BOLETA';
    case FACTURA = 'FACTURA';

    public function serie(): string
    {
        return match ($this) {
            self::BOLETA => 'B001',
            self::FACTURA => 'F001',
        };
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::BOLETA => 'Boleta de venta',
            self::FACTURA => 'Factura',
        };
    }
}
