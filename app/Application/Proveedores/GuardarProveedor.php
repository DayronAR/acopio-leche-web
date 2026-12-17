<?php

declare(strict_types=1);

namespace App\Application\Proveedores;

use App\Domain\Enums\CalificacionProveedor;
use App\Domain\Proveedor;
use App\Domain\Repositories\ProveedorRepositorio;
use App\Domain\Repositories\UbicacionProveedorRepositorio;
use App\Domain\UbicacionProveedor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Crea o actualiza un proveedor (mismo caso de uso: la única diferencia es si ya tiene id).
 *
 * EXTENSIÓN PROPUESTA (Fase 3, pendiente de validar con el interesado): todo proveedor nace, y
 * se mantiene, con al menos una ubicación activa. Los parámetros *Inicial son obligatorios:
 * - siempre, al crear ($id es null);
 * - también al EDITAR un proveedor que hoy no tiene ninguna ubicación activa — "se exige al
 *   guardar su próxima edición", sin inventar coordenadas en la migración.
 * Un proveedor que YA tiene ubicación no los necesita al editar sus datos generales: sus
 * ubicaciones se manejan aparte, desde su ficha (GuardarUbicacionProveedor/DarDeBajaUbicacionProveedor).
 *
 * $exigirUbicacion existe por la API de sincronización con la app móvil (ProveedorController):
 * la Fase 3 es explícitamente solo web ("no tocar la app móvil"), así que un proveedor creado o
 * editado desde el celular NO se bloquea por esta regla nueva — queda "sin ubicación" hasta que
 * se edite desde la web, igual que un proveedor real ya existente antes de esta fase.
 */
final readonly class GuardarProveedor
{
    public function __construct(
        private ProveedorRepositorio $proveedores,
        private UbicacionProveedorRepositorio $ubicaciones,
    ) {}

    public function ejecutar(
        ?string $id,
        string $nombre,
        string $documento,
        string $telefono,
        string $sector,
        bool $entregaDirectaEnPlanta,
        int $numeroVacas,
        CalificacionProveedor $calificacion,
        bool $activo,
        ?string $nombreUbicacionInicial = null,
        ?float $latitudInicial = null,
        ?float $longitudInicial = null,
        ?string $referenciaInicial = null,
        bool $exigirUbicacion = true,
    ): Proveedor {
        $necesitaUbicacionInicial = $exigirUbicacion && ($id === null || $this->ubicaciones->listarActivasPorProveedor($id) === []);

        if ($necesitaUbicacionInicial && ($nombreUbicacionInicial === null || $latitudInicial === null || $longitudInicial === null)) {
            throw new \InvalidArgumentException('Este proveedor requiere al menos una ubicación (nombre y coordenadas).');
        }

        return DB::transaction(function () use (
            $id, $nombre, $documento, $telefono, $sector, $entregaDirectaEnPlanta, $numeroVacas,
            $calificacion, $activo, $necesitaUbicacionInicial, $nombreUbicacionInicial, $latitudInicial, $longitudInicial, $referenciaInicial,
        ) {
            $proveedor = new Proveedor(
                id: $id ?? (string) Str::uuid(),
                nombre: $nombre,
                documento: $documento,
                telefono: $telefono,
                sector: $sector,
                entregaDirectaEnPlanta: $entregaDirectaEnPlanta,
                numeroVacas: $numeroVacas,
                calificacion: $calificacion,
                activo: $activo,
            );

            $this->proveedores->guardar($proveedor);

            if ($necesitaUbicacionInicial) {
                $this->ubicaciones->guardar(new UbicacionProveedor(
                    id: (string) Str::uuid(),
                    proveedorId: $proveedor->id,
                    nombre: $nombreUbicacionInicial,
                    latitud: $latitudInicial,
                    longitud: $longitudInicial,
                    referencia: $referenciaInicial,
                    actual: true,
                ));
            }

            return $proveedor;
        });
    }
}
