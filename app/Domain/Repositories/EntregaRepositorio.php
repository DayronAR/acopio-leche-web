<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entrega;

interface EntregaRepositorio
{
    public function guardar(Entrega $entrega): void;

    public function buscarPorId(string $id): ?Entrega;

    /** Entregas aceptadas (o ya liquidadas) de un proveedor dentro de un rango de fechas [desde, hasta]. */
    public function listarAceptadasEnRango(string $proveedorId, \DateTimeImmutable $desde, \DateTimeImmutable $hasta): array;

    /** @return list<string> ids de proveedor con al menos una entrega aceptada en el rango. */
    public function listarProveedorIdsConEntregasAceptadasEnRango(\DateTimeImmutable $desde, \DateTimeImmutable $hasta): array;

    /** Si el proveedor ya tiene en $fecha una entrega que no está cancelada, sin contar $excluirId (RN-04). */
    public function existeEntregaVigenteDelDia(string $proveedorId, \DateTimeImmutable $fecha, string $excluirId): bool;
}
