<?php

declare(strict_types=1);

namespace App\Domain\Services;

use App\Domain\Liquidacion;

/**
 * Ensambla la Liquidacion semanal de un proveedor (RF-06/RF-07). Traducido desde
 * CalculadoraLiquidacion.kt, con una diferencia deliberada: allí `montoBruto` se calcula ahí
 * mismo como `litrosAceptados * precioPorLitroVigente` (un solo precio para toda la semana).
 * Esta web sigue al pie de la letra la regla confirmada por el interesado ("el pago de UNA
 * ENTREGA usa el precio vigente en la fecha de ESA entrega, no el actual"): el monto bruto se
 * calcula entrega por entrega en GenerarLiquidacionSemanal (Application) — cada una puede caer
 * en una temporada de precio distinta — y aquí solo se recibe ya sumado.
 *
 * montoFinal siempre es igual a montoBruto, igual que en Kotlin: TODO explícito ahí sobre por
 * qué no se resta ni se suma nada todavía (bonificación por grasa alta NO CONFIRMADA con el
 * interesado; el precio solo se ajusta a la baja mediante sanciones aplicadas, nunca al alza,
 * y esa resta en sí tampoco está implementada porque RN-10 no especifica cuánto reducir).
 */
final class CalculadoraLiquidacion
{
    public static function calcular(
        string $id,
        string $proveedorId,
        \DateTimeImmutable $semanaInicio,
        float $litrosAceptados,
        float $montoBruto,
        bool $tieneSancionReduccionPendiente = false,
        bool $generadaAutomaticamente = true,
    ): Liquidacion {
        $montoFinal = $montoBruto;

        return new Liquidacion(
            id: $id,
            proveedorId: $proveedorId,
            semanaInicio: $semanaInicio,
            litrosAceptados: $litrosAceptados,
            montoBruto: $montoBruto,
            montoFinal: $montoFinal,
            tieneSancionPendienteDeMonto: $tieneSancionReduccionPendiente,
            fechaPago: CicloSemanal::fechaDePago($semanaInicio),
            generadaAutomaticamente: $generadaAutomaticamente,
        );
    }
}
