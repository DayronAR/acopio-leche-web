<?php

declare(strict_types=1);

namespace App\Domain\Enums;

/**
 * Motivo de un reclamo del productor. LITROS, CALIDAD y OTRO van sobre una entrega; PAGO sobre
 * una liquidación. Solo LITROS corrige algo automáticamente al aceptarse (los litros de la entrega).
 */
enum TipoReclamo: string
{
    case LITROS = 'LITROS';
    case CALIDAD = 'CALIDAD';
    case PAGO = 'PAGO';
    case OTRO = 'OTRO';

    public function etiqueta(): string
    {
        return match ($this) {
            self::LITROS => 'Litros mal registrados',
            self::CALIDAD => 'Calidad o rechazo',
            self::PAGO => 'Pago',
            self::OTRO => 'Otro',
        };
    }

    public function esSobreEntrega(): bool
    {
        return $this !== self::PAGO;
    }
}
