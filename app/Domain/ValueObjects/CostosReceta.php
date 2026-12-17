<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

use App\Domain\InsumoLacteo;
use App\Domain\ProductoVenta;
use App\Domain\Receta;

/**
 * Desglose de costos de una Receta, calculado con el precio VIGENTE de cada insumo — es la
 * ficha técnica de hoy, no un histórico (eso lo guarda ProduccionDerivado aparte).
 *
 * EXTENSIÓN PROPUESTA (Fase 1.5, pendiente de validar con el interesado): cada ingrediente ya
 * describe la cantidad para UNA unidad (ver Receta), así que `costoPorUnidad` es directamente la
 * suma de los costos de ingrediente — no hay un "costoTotal de la receta" aparte que dividir.
 *
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): el precio de venta e IGV
 * ya no viven en Receta, sino en el ProductoVenta vinculado a ella (si tiene uno, y si ya está
 * CONFIGURADO). Sin ProductoVenta vendible, `precioVentaNeto`/`margenPorUnidad`/
 * `porcentajeCostoSobreVenta` quedan `null` — la ficha técnica solo puede mostrar el costo.
 *
 * `precioVentaNeto` es el precio de venta sin el IGV (ProductoVenta::precioUnitario /
 * (1 + tipoAfectacionIgv->porcentaje($tasaIgvVigente)/100)): el margen y el % de costo real de la
 * operación se calculan sobre ese precio neto, no sobre el bruto — de lo contrario el margen
 * quedaría inflado por dinero que en realidad es para el fisco, no ganancia. `$tasaIgvVigente`
 * (Fase 4) la resuelve quien llama (config('comprobantes.tasa_igv')): el dominio no lee
 * configuración de Laravel.
 *
 * CORRECCIÓN (bug reportado desde la ficha técnica): `tasaIgvAplicada` expone el porcentaje de
 * IGV YA RESUELTO, para que ninguna vista tenga que llamar
 * `$productoVenta->tipoAfectacionIgv->porcentaje(...)` por su cuenta — ese método exige la tasa
 * vigente como argumento desde la Fase 4, y una vista Blade no tiene por qué conocerla ni leer
 * configuración: si necesita mostrarla, la pide aquí, ya calculada.
 *
 * calcular() es una función pura (sin repositorios ni I/O) a propósito: quien la llama (el caso
 * de uso CalcularCostosReceta) es responsable de resolver los InsumoLacteo/ProductoVenta
 * actuales: así esta fórmula es trivial de probar y de reutilizar.
 */
final readonly class CostosReceta
{
    /** @param list<CostoIngrediente> $porIngrediente */
    public function __construct(
        public array $porIngrediente,
        public float $costoPorUnidad,
        public ?float $precioVentaNeto = null,
        /** Margen de beneficio neto por unidad: precioVentaNeto - costoPorUnidad. */
        public ?float $margenPorUnidad = null,
        /** Porcentaje (0-100) que el costo por unidad representa sobre el precio de venta neto. */
        public ?float $porcentajeCostoSobreVenta = null,
        /** Porcentaje de IGV aplicado (0 si EXONERADO, la tasa vigente si GRAVADO). */
        public ?float $tasaIgvAplicada = null,
    ) {}

    /** @param array<string, InsumoLacteo> $insumosPorId indexado por InsumoLacteo::$id */
    public static function calcular(Receta $receta, array $insumosPorId, ?ProductoVenta $productoVenta, float $tasaIgvVigente): self
    {
        $costoPorUnidad = 0.0;
        $detalle = [];

        foreach ($receta->ingredientes as $ingrediente) {
            $insumo = $insumosPorId[$ingrediente->insumoId]
                ?? throw new \InvalidArgumentException("Falta el insumo «{$ingrediente->insumoId}» para calcular el costo de la receta");

            $costoIngrediente = $ingrediente->cantidad * $insumo->precioPorUnidad;
            $costoPorUnidad += $costoIngrediente;

            // El porcentaje de cada ingrediente se completa en una segunda pasada: depende del
            // costo por unidad total, que recién se termina de sumar al final de esta primera.
            $detalle[] = [$ingrediente, $insumo, $costoIngrediente];
        }

        $porIngrediente = array_map(
            fn (array $fila) => new CostoIngrediente(
                insumoId: $fila[1]->id,
                nombreInsumo: $fila[1]->nombreInsumo,
                cantidad: $fila[0]->cantidad,
                costoUnitario: $fila[1]->precioPorUnidad,
                costoTotal: $fila[2],
                porcentaje: $costoPorUnidad > 0 ? ($fila[2] / $costoPorUnidad) * 100 : 0.0,
            ),
            $detalle,
        );

        if ($productoVenta === null || ! $productoVenta->esVendible()) {
            return new self(porIngrediente: $porIngrediente, costoPorUnidad: $costoPorUnidad);
        }

        $tasaIgvAplicada = $productoVenta->tipoAfectacionIgv->porcentaje($tasaIgvVigente);
        $precioVentaNeto = $productoVenta->precioUnitario / (1 + $tasaIgvAplicada / 100);

        return new self(
            porIngrediente: $porIngrediente,
            costoPorUnidad: $costoPorUnidad,
            precioVentaNeto: $precioVentaNeto,
            margenPorUnidad: $precioVentaNeto - $costoPorUnidad,
            porcentajeCostoSobreVenta: $precioVentaNeto > 0 ? ($costoPorUnidad / $precioVentaNeto) * 100 : 0.0,
            tasaIgvAplicada: $tasaIgvAplicada,
        );
    }
}
