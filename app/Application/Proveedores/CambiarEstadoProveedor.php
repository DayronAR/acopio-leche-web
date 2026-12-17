<?php

declare(strict_types=1);

namespace App\Application\Proveedores;

use App\Domain\Exceptions\RegistroNoEncontradoException;
use App\Domain\Proveedor;
use App\Domain\Repositories\ProveedorRepositorio;

/**
 * Activa o retira del padrón a un proveedor. Nunca se borra físicamente: un proveedor
 * retirado conserva su historial de entregas, análisis y pagos (mismo patrón que
 * CentroAcopio::activo).
 */
final readonly class CambiarEstadoProveedor
{
    public function __construct(
        private ProveedorRepositorio $proveedores,
    ) {}

    public function ejecutar(string $id, bool $activo): void
    {
        $proveedor = $this->proveedores->buscarPorId($id);

        if ($proveedor === null) {
            throw new RegistroNoEncontradoException('el proveedor', $id);
        }

        $this->proveedores->guardar(new Proveedor(
            id: $proveedor->id,
            nombre: $proveedor->nombre,
            documento: $proveedor->documento,
            telefono: $proveedor->telefono,
            sector: $proveedor->sector,
            entregaDirectaEnPlanta: $proveedor->entregaDirectaEnPlanta,
            numeroVacas: $proveedor->numeroVacas,
            calificacion: $proveedor->calificacion,
            activo: $activo,
        ));
    }
}
