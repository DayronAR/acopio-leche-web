<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\ProduccionDerivado;

/**
 * Sin eliminar(): una producción no se borra (destruiría la trazabilidad de qué se produjo),
 * se anula (ProduccionDerivado::$anulada) guardando la misma entidad con guardar(); ver
 * AnularProduccionDerivado.
 */
interface ProduccionDerivadoRepositorio
{
    public function guardar(ProduccionDerivado $produccion): void;

    public function buscarPorId(string $id): ?ProduccionDerivado;

    /** @return list<ProduccionDerivado> */
    public function listarTodas(): array;

    /**
     * Líneas no anuladas de $recetaId, con su producción y fecha — para sumarle al producto de
     * venta lo que se produjo antes de que existiera (ver SumarProduccionesSinStock).
     *
     * @return list<array{produccionId: string, cantidad: int, fecha: \DateTimeImmutable}>
     */
    public function listarLineasVigentesDeReceta(string $recetaId): array;
}
