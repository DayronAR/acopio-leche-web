<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): fórmula pura del costo
 * promedio ponderado (sin repositorios ni I/O), con bcmath — nunca con el operador `*`/`/` de
 * float. Se usa al registrar una compra (incremental, sobre el estado actual) y al anular una
 * (recálculo completo, recorriendo el historial de ingresos vigentes — ver
 * App\Application\Compras\AnularCompra).
 *
 * Redondeado a 4 decimales, mismo criterio que InsumoLacteo::precioPorUnidad (columna
 * decimal(14,4) — los insumos con cantidades chicas, como el cuajo, necesitan esa precisión).
 */
final readonly class CostoPromedioPonderado
{
    public static function calcular(float $cantidadActual, float $precioActual, float $cantidadNueva, float $precioNuevo): float
    {
        if ($cantidadNueva <= 0) {
            throw new \InvalidArgumentException('La cantidad nueva de un costo promedio ponderado debe ser mayor a cero');
        }

        $valorActual = bcmul((string) $cantidadActual, (string) $precioActual, 10);
        $valorNuevo = bcmul((string) $cantidadNueva, (string) $precioNuevo, 10);
        $cantidadTotal = bcadd((string) $cantidadActual, (string) $cantidadNueva, 10);

        $nuevoPrecio = bcdiv(bcadd($valorActual, $valorNuevo, 10), $cantidadTotal, 10);

        return round((float) $nuevoPrecio, 4);
    }

    private function __construct() {}
}
