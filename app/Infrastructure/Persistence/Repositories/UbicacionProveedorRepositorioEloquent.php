<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Repositories\UbicacionProveedorRepositorio;
use App\Domain\UbicacionProveedor as UbicacionProveedorDominio;
use App\Infrastructure\Persistence\Eloquent\UbicacionProveedor as UbicacionProveedorEloquent;

final class UbicacionProveedorRepositorioEloquent implements UbicacionProveedorRepositorio
{
    public function guardar(UbicacionProveedorDominio $ubicacion): void
    {
        $modelo = UbicacionProveedorEloquent::find($ubicacion->id) ?? new UbicacionProveedorEloquent;

        $modelo->id = $ubicacion->id;
        $modelo->proveedor_id = $ubicacion->proveedorId;
        $modelo->nombre = $ubicacion->nombre;
        $modelo->latitud = $ubicacion->latitud;
        $modelo->longitud = $ubicacion->longitud;
        $modelo->referencia = $ubicacion->referencia;
        $modelo->actual = $ubicacion->actual;
        $modelo->activa = $ubicacion->activa;
        $modelo->save();
    }

    public function buscarPorId(string $id): ?UbicacionProveedorDominio
    {
        $modelo = UbicacionProveedorEloquent::find($id);

        return $modelo === null ? null : $this->aDominio($modelo);
    }

    public function listarPorProveedor(string $proveedorId): array
    {
        return UbicacionProveedorEloquent::where('proveedor_id', $proveedorId)
            ->orderBy('created_at')
            ->get()
            ->map(fn (UbicacionProveedorEloquent $m) => $this->aDominio($m))
            ->all();
    }

    public function listarActivasPorProveedor(string $proveedorId): array
    {
        return UbicacionProveedorEloquent::where('proveedor_id', $proveedorId)
            ->where('activa', true)
            ->orderBy('created_at')
            ->get()
            ->map(fn (UbicacionProveedorEloquent $m) => $this->aDominio($m))
            ->all();
    }

    public function buscarActualDeProveedor(string $proveedorId): ?UbicacionProveedorDominio
    {
        $modelo = UbicacionProveedorEloquent::where('proveedor_id', $proveedorId)
            ->where('actual', true)
            ->where('activa', true)
            ->first();

        return $modelo === null ? null : $this->aDominio($modelo);
    }

    private function aDominio(UbicacionProveedorEloquent $modelo): UbicacionProveedorDominio
    {
        return new UbicacionProveedorDominio(
            id: $modelo->id,
            proveedorId: $modelo->proveedor_id,
            nombre: $modelo->nombre,
            latitud: (float) $modelo->latitud,
            longitud: (float) $modelo->longitud,
            referencia: $modelo->referencia,
            actual: (bool) $modelo->actual,
            activa: (bool) $modelo->activa,
        );
    }
}
