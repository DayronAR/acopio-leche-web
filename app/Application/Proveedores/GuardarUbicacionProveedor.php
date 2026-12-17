<?php

declare(strict_types=1);

namespace App\Application\Proveedores;

use App\Domain\Exceptions\RegistroNoEncontradoException;
use App\Domain\Repositories\UbicacionProveedorRepositorio;
use App\Domain\UbicacionProveedor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * EXTENSIÓN PROPUESTA (Fase 3, pendiente de validar con el interesado): crea o edita una
 * ubicación del proveedor. Si $marcarComoActual es true, la marca como ACTUAL y desmarca
 * cualquier otra que lo fuera — todo dentro de una transacción con lockForUpdate sobre las filas
 * del proveedor para que dos guardados concurrentes no dejen dos "actuales" a la vez (mismo
 * patrón de bloqueo que GuardarRutaAcopio en la Fase 1).
 */
final readonly class GuardarUbicacionProveedor
{
    public function __construct(
        private UbicacionProveedorRepositorio $ubicaciones,
    ) {}

    public function ejecutar(
        ?string $id,
        string $proveedorId,
        string $nombre,
        float $latitud,
        float $longitud,
        ?string $referencia,
        bool $marcarComoActual,
    ): UbicacionProveedor {
        return DB::transaction(function () use ($id, $proveedorId, $nombre, $latitud, $longitud, $referencia, $marcarComoActual) {
            DB::table('ubicaciones_proveedor')->where('proveedor_id', $proveedorId)->lockForUpdate()->get();

            $ubicacion = new UbicacionProveedor(
                id: $id ?? (string) Str::uuid(),
                proveedorId: $proveedorId,
                nombre: $nombre,
                latitud: $latitud,
                longitud: $longitud,
                referencia: $referencia,
                actual: $marcarComoActual,
            );

            if ($marcarComoActual) {
                $actualPrevia = $this->ubicaciones->buscarActualDeProveedor($proveedorId);
                if ($actualPrevia !== null && $actualPrevia->id !== $ubicacion->id) {
                    $this->ubicaciones->guardar($actualPrevia->sinSerActual());
                }
            }

            $this->ubicaciones->guardar($ubicacion);

            return $ubicacion;
        });
    }

    public function marcarComoActual(string $ubicacionId): UbicacionProveedor
    {
        return DB::transaction(function () use ($ubicacionId) {
            $ubicacion = $this->ubicaciones->buscarPorId($ubicacionId)
                ?? throw new RegistroNoEncontradoException('la ubicación', $ubicacionId);

            DB::table('ubicaciones_proveedor')->where('proveedor_id', $ubicacion->proveedorId)->lockForUpdate()->get();

            $actualPrevia = $this->ubicaciones->buscarActualDeProveedor($ubicacion->proveedorId);
            if ($actualPrevia !== null && $actualPrevia->id !== $ubicacion->id) {
                $this->ubicaciones->guardar($actualPrevia->sinSerActual());
            }

            $nuevaActual = $ubicacion->comoActual();
            $this->ubicaciones->guardar($nuevaActual);

            return $nuevaActual;
        });
    }
}
