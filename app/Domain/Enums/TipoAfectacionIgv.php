<?php

declare(strict_types=1);

namespace App\Domain\Enums;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): catálogo cerrado, no un
 * porcentaje libre por producto (el IGV en Perú es una tasa nacional, no algo que cada producto
 * fije a su gusto). GRAVADO usa la tasa vigente que le pasen (ver config('comprobantes.tasa_igv'),
 * resuelta por la capa de aplicación — el dominio no lee configuración); EXONERADO nunca paga IGV,
 * sin importar la tasa vigente.
 *
 * EXTENSIÓN PROPUESTA (Fase 4, pendiente de validar con el interesado): antes esta tasa era una
 * constante fija de 18% en este enum. Ahora es configurable (la tasa puede cambiar con el tiempo),
 * así que quien la conoce (la capa de aplicación) la pasa explícitamente — el dominio no depende
 * de Laravel. Cada línea de venta congela la tasa que le aplicó (ver App\Domain\VentaLinea), así
 * que un cambio posterior nunca altera un comprobante ya emitido.
 */
enum TipoAfectacionIgv: string
{
    case GRAVADO = 'GRAVADO';
    case EXONERADO = 'EXONERADO';

    public function porcentaje(float $tasaGravadoVigente): float
    {
        return match ($this) {
            self::GRAVADO => $tasaGravadoVigente,
            self::EXONERADO => 0.0,
        };
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::GRAVADO => 'Gravado (IGV)',
            self::EXONERADO => 'Exonerado',
        };
    }
}
