<?php

declare(strict_types=1);

namespace App\Application\Proveedores;

use App\Domain\Exceptions\DebeElegirNuevaUbicacionActualException;
use App\Domain\Exceptions\RegistroNoEncontradoException;
use App\Domain\Exceptions\UbicacionNoPerteneceAlProveedorException;
use App\Domain\Exceptions\UltimaUbicacionActivaException;
use App\Domain\Repositories\UbicacionProveedorRepositorio;
use App\Domain\UbicacionProveedor;
use Illuminate\Support\Facades\DB;

/**
 * EXTENSIÓN PROPUESTA (Fase 3, pendiente de validar con el interesado): baja lógica de una
 * ubicación de proveedor.
 *
 * - Si es la última activa: rechazada (UltimaUbicacionActivaException).
 * - Si es la ACTUAL y queda exactamente 1 activa restante: esa pasa a ser la actual
 *   automáticamente, sin necesidad de indicarla.
 * - Si es la ACTUAL y quedan 2+ activas restantes: $nuevaActualId es OBLIGATORIO (sin
 *   preselección posible) — DebeElegirNuevaUbicacionActualException si no se indica.
 * - Si no es la ACTUAL: se da de baja sin tocar la actual vigente, $nuevaActualId se ignora.
 */
final readonly class DarDeBajaUbicacionProveedor
{
    public function __construct(
        private UbicacionProveedorRepositorio $ubicaciones,
    ) {}

    public function ejecutar(string $ubicacionId, ?string $nuevaActualId = null): void
    {
        DB::transaction(function () use ($ubicacionId, $nuevaActualId) {
            $objetivo = $this->ubicaciones->buscarPorId($ubicacionId)
                ?? throw new RegistroNoEncontradoException('la ubicación', $ubicacionId);

            DB::table('ubicaciones_proveedor')->where('proveedor_id', $objetivo->proveedorId)->lockForUpdate()->get();

            $activas = $this->ubicaciones->listarActivasPorProveedor($objetivo->proveedorId);

            if (count($activas) <= 1) {
                throw new UltimaUbicacionActivaException;
            }

            $restantes = array_values(array_filter($activas, fn (UbicacionProveedor $u) => $u->id !== $ubicacionId));

            $nuevaActual = null;

            if ($objetivo->actual) {
                if (count($restantes) === 1) {
                    $nuevaActual = $restantes[0];
                } else {
                    if ($nuevaActualId === null) {
                        throw new DebeElegirNuevaUbicacionActualException;
                    }

                    $nuevaActual = null;
                    foreach ($restantes as $candidata) {
                        if ($candidata->id === $nuevaActualId) {
                            $nuevaActual = $candidata;
                            break;
                        }
                    }

                    if ($nuevaActual === null) {
                        throw new UbicacionNoPerteneceAlProveedorException;
                    }
                }
            }

            $this->ubicaciones->guardar($objetivo->dadaDeBaja());

            if ($nuevaActual !== null) {
                $this->ubicaciones->guardar($nuevaActual->comoActual());
            }
        });
    }
}
