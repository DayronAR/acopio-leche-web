<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Registro de producción de derivados lácteos del día: una cabecera (fecha, responsable,
 * observaciones) con un detalle de una o más recetas, cada una con sus propias unidades
 * producidas, costo y consumos de insumo (ver App\Domain\DetalleProduccionDerivado). Traducido
 * originalmente desde `data class ProduccionDerivado` de ProduccionDerivado.kt; ampliado aquí en
 * la web con control de stock, receta y costeo (la app móvil no gestiona nada de esto).
 *
 * EXTENSIÓN CONFIRMADA (Fase 3, pedida por el interesado): antes una producción era de una sola
 * receta (recetaId/cantidadUnidadesProducidas/costoTotal/consumos vivían en la propia cabecera);
 * ahora representa la producción del día completa, con 1 o más recetas — el detalle no puede
 * repetir la misma receta dos veces en la misma producción (RegistrarProduccionDerivado valida
 * esto también con RecetaDuplicadaEnProduccionException, antes de llegar aquí, para dar un
 * mensaje con el nombre de la receta; esta validación es la defensa en profundidad). La
 * anulación es receta por receta (`DetalleProduccionDerivado::anulada`), no de la producción
 * entera: el resto del detalle sigue vigente aunque se anule una de sus recetas.
 */
final readonly class ProduccionDerivado
{
    /** @param list<DetalleProduccionDerivado> $detalle */
    public function __construct(
        public string $id,
        public string $codigoLote,
        public \DateTimeImmutable $fechaProduccion,
        public string $responsableId,
        public ?string $observaciones,
        public array $detalle,
    ) {
        if ($this->detalle === []) {
            throw new \InvalidArgumentException('Una producción debe tener al menos una receta en su detalle');
        }

        $recetaIds = array_map(fn (DetalleProduccionDerivado $d) => $d->recetaId, $this->detalle);

        if (count($recetaIds) !== count(array_unique($recetaIds))) {
            throw new \InvalidArgumentException('Una producción no puede repetir la misma receta en su detalle');
        }
    }

    /** Todas las recetas del día fueron anuladas una por una — la producción ya no aportó nada. */
    public function estaCompletamenteAnulada(): bool
    {
        return array_all($this->detalle, fn (DetalleProduccionDerivado $d) => $d->anulada);
    }
}
