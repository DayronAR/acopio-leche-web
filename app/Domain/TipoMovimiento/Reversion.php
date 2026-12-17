<?php

declare(strict_types=1);

namespace App\Domain\TipoMovimiento;

/**
 * Compensa el stock que descontó un Consumo cuando la línea de producción que lo generó se
 * anula (AnularProduccionDerivado, receta por receta). Deliberadamente distinta de Ingreso: no
 * es una compra, así que NO actualiza InsumoLacteo::precioPorUnidad — solo repone la cantidad.
 *
 * Nunca reemplaza ni borra el Consumo original: ambos quedan en el historial para que se lea
 * la verdad completa ("se produjo, y luego se anuló"), no solo el resultado neto. Referenciado
 * a la línea, no a la cabecera — mismo motivo que Consumo.
 */
final readonly class Reversion implements TipoMovimiento
{
    public function __construct(
        public string $detalleProduccionDerivadoId,
    ) {}
}
