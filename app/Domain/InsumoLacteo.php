<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Enums\OrigenIngresoInsumo;
use App\Domain\Enums\UnidadMedida;

/**
 * Insumo para el procesamiento de derivados (cuajo, leche recibida para producción, etc.),
 * con control de inventario (Fase 5 ampliada): cuánto hay disponible, en qué unidad, y a qué
 * precio se repone. Traducido originalmente desde `data class InsumoLacteo` de InsumoLacteo.kt,
 * ampliado aquí solo en la web (la app móvil no gestiona stock ni recetas).
 *
 * `cantidadDisponible` NUNCA se edita directamente desde el alta/edición de este catálogo: solo
 * cambia a través de un MovimientoInsumo (ingreso, consumo, reversión o ajuste), para que el
 * stock siempre tenga un movimiento que lo explique.
 *
 * `precioPorUnidad` es un precio único vigente: para `origenIngreso=COMPRA` es el COSTO PROMEDIO
 * PONDERADO de las compras vigentes (ver App\Application\Compras\RegistrarCompra); para
 * `origenIngreso=ACOPIO` lo reemplaza directo cada ingreso, igual que antes. Una Receta y una
 * ProduccionDerivado copian su valor en el momento en que lo usan, para no perder el costo
 * histórico si el precio cambia después.
 *
 * `origenIngreso` es fijo desde que se crea el insumo (nunca editable) — decide si el insumo se
 * repone por Compras (con comprobante) o por RegistrarIngresoDesdeAcopio (la leche, que no se
 * "compra").
 *
 * `activo` es baja lógica, igual que Proveedor/CentroAcopio: un insumo nunca se elimina (tiene
 * movimientos y puede estar en recetas), solo se desactiva para no seguir usándolo en recetas
 * nuevas.
 */
final readonly class InsumoLacteo
{
    public function __construct(
        public string $id,
        public string $nombreInsumo,
        public float $cantidadDisponible,
        public UnidadMedida $unidadMedida,
        public float $precioPorUnidad,
        public float $stockMinimo,
        public bool $activo,
        public \DateTimeImmutable $fechaIngreso,
        public OrigenIngresoInsumo $origenIngreso = OrigenIngresoInsumo::COMPRA,
    ) {
        if (trim($this->nombreInsumo) === '') {
            throw new \InvalidArgumentException('El nombre del insumo no puede estar vacío');
        }

        if ($this->cantidadDisponible < 0) {
            throw new \InvalidArgumentException('La cantidad disponible de un insumo no puede ser negativa');
        }

        if ($this->precioPorUnidad <= 0) {
            throw new \InvalidArgumentException('El precio por unidad de un insumo debe ser mayor a cero');
        }

        if ($this->stockMinimo < 0) {
            throw new \InvalidArgumentException('El stock mínimo de un insumo no puede ser negativo');
        }
    }

    /** Para la alerta visual del listado: se está por agotar cuando ya tocó el mínimo o menos. */
    public function stockBajo(): bool
    {
        return $this->cantidadDisponible <= $this->stockMinimo;
    }
}
