<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Una línea del detalle de una ProduccionDerivado: cuántas unidades se produjeron de UNA receta
 * dentro de esa producción del día, con su propio costo congelado y sus propios consumos de
 * insumo (ya no mezclados con los de otras recetas de la misma producción — necesario para poder
 * anular una receta del detalle sin tocar el stock que consumieron las demás).
 *
 * `anulada` vive a este nivel (no en la cabecera): la anulación es receta por receta dentro de
 * una misma producción, no de la producción entera (decisión confirmada por el usuario).
 */
final readonly class DetalleProduccionDerivado
{
    /** @param list<ConsumoInsumoProduccion> $consumos */
    public function __construct(
        public string $id,
        public string $recetaId,
        public int $cantidadUnidadesProducidas,
        public float $costoTotal,
        public array $consumos,
        public bool $anulada,
    ) {
        if ($this->cantidadUnidadesProducidas < 1) {
            throw new \InvalidArgumentException('La cantidad de unidades producidas debe ser al menos 1');
        }

        if ($this->costoTotal < 0) {
            throw new \InvalidArgumentException('El costo total de una producción no puede ser negativo');
        }

        if ($this->consumos === []) {
            throw new \InvalidArgumentException('Una producción debe tener al menos un consumo de insumo registrado');
        }
    }

    /** Conveniencia de solo lectura para pantallas: redondea solo al mostrar. */
    public function costoPorUnidad(): float
    {
        return $this->costoTotal / $this->cantidadUnidadesProducidas;
    }

    /** Nueva instancia marcada como anulada. El resto queda intacto. */
    public function conAnulacion(): self
    {
        return new self(
            id: $this->id,
            recetaId: $this->recetaId,
            cantidadUnidadesProducidas: $this->cantidadUnidadesProducidas,
            costoTotal: $this->costoTotal,
            consumos: $this->consumos,
            anulada: true,
        );
    }
}
