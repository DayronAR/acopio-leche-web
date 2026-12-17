<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Compra;

interface CompraRepositorio
{
    public function guardar(Compra $compra): void;

    public function buscarPorId(string $id): ?Compra;

    /** @return list<Compra> */
    public function listarTodas(): array;

    /**
     * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): las compras NO
     * anuladas que tienen al menos una línea de $insumoId, en orden cronológico ascendente — la
     * usa AnularCompra para recalcular el costo promedio ponderado desde el historial de
     * ingresos vigente, sin la compra que se está anulando.
     *
     * @return list<Compra>
     */
    public function listarVigentesPorInsumoOrdenadasPorFecha(string $insumoId): array;
}
