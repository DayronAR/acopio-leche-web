<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

use App\Domain\Enums\TipoAfectacionIgv;
use App\Domain\VentaLinea;

/**
 * EXTENSIÓN PROPUESTA (Fase 4, pendiente de validar con el interesado): desglose de IGV de un
 * comprobante, calculado a partir de las líneas YA CONGELADAS de una Venta (tipoAfectacionIgv y
 * tasaIgv de cada línea, no del ProductoVenta actual ni de la tasa vigente hoy — ver
 * App\Domain\VentaLinea). Función pura, sin repositorios ni I/O.
 *
 * Por línea:
 * - GRAVADO:   valorVenta = round(subtotal / (1 + tasaIgv/100), 2); igv = subtotal - valorVenta.
 * - EXONERADO: valorVenta = subtotal; igv = 0.
 *
 * `igv` se define como el RESIDUO (subtotal - valorVenta), nunca con una fórmula independiente:
 * así, sin importar el redondeo de cada valorVenta, la suma de subtotales de esa línea siempre
 * cuadra exacto con valorVenta + igv — y por lo tanto el invariante de la clase
 * (operacionGravada + operacionExonerada + igv === total) se cumple SIEMPRE, incluso en casos de
 * redondeo difícil, no solo "en la mayoría de los casos".
 *
 * `tasaGravadaAplicada` es la tasa congelada (VentaLinea::$tasaIgv) de la PRIMERA línea GRAVADA —
 * todas las líneas GRAVADO de una misma venta comparten la misma tasa (se resuelven de
 * config('comprobantes.tasa_igv') en el mismo instante, al registrar la venta), así que no hace
 * falta promediarlas. `null` si la venta no tiene ninguna línea gravada. Se expone para que el
 * comprobante pueda mostrar "IGV (18%)" sin que la vista tenga que leer el dominio ni la
 * configuración por su cuenta.
 */
final readonly class ResumenComprobante
{
    public function __construct(
        public float $operacionGravada,
        public float $operacionExonerada,
        public float $igv,
        public float $total,
        public ?float $tasaGravadaAplicada = null,
    ) {}

    /** @param list<VentaLinea> $lineas */
    public static function desde(array $lineas): self
    {
        $opGravada = '0';
        $opExonerada = '0';
        $igvAcumulado = '0';
        $totalSubtotales = '0';
        $tasaGravadaAplicada = null;

        foreach ($lineas as $linea) {
            $subtotal = number_format($linea->subtotal, 2, '.', '');
            $totalSubtotales = bcadd($totalSubtotales, $subtotal, 10);

            if ($linea->tipoAfectacionIgv === TipoAfectacionIgv::EXONERADO) {
                $opExonerada = bcadd($opExonerada, $subtotal, 10);

                continue;
            }

            $tasaGravadaAplicada ??= $linea->tasaIgv;

            $divisor = bcadd('1', bcdiv((string) $linea->tasaIgv, '100', 10), 10);
            $valorVenta = number_format(round((float) bcdiv($subtotal, $divisor, 10), 2), 2, '.', '');
            $igvLinea = bcsub($subtotal, $valorVenta, 10);

            $opGravada = bcadd($opGravada, $valorVenta, 10);
            $igvAcumulado = bcadd($igvAcumulado, $igvLinea, 10);
        }

        return new self(
            operacionGravada: round((float) $opGravada, 2),
            operacionExonerada: round((float) $opExonerada, 2),
            igv: round((float) $igvAcumulado, 2),
            total: round((float) $totalSubtotales, 2),
            tasaGravadaAplicada: $tasaGravadaAplicada,
        );
    }
}
