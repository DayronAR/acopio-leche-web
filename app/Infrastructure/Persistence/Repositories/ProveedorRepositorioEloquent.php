<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Proveedor as ProveedorDominio;
use App\Domain\Repositories\ProveedorRepositorio;
use App\Infrastructure\Persistence\Eloquent\Proveedor as ProveedorEloquent;

final class ProveedorRepositorioEloquent implements ProveedorRepositorio
{
    public function guardar(ProveedorDominio $proveedor): void
    {
        $modelo = ProveedorEloquent::find($proveedor->id) ?? new ProveedorEloquent();

        $modelo->id = $proveedor->id;
        $modelo->nombre = $proveedor->nombre;
        $modelo->documento = $proveedor->documento;
        $modelo->telefono = $proveedor->telefono;
        $modelo->sector = $proveedor->sector;
        $modelo->entrega_directa_en_planta = $proveedor->entregaDirectaEnPlanta;
        $modelo->numero_vacas = $proveedor->numeroVacas;
        $modelo->calificacion = $proveedor->calificacion;
        $modelo->activo = $proveedor->activo;
        $modelo->save();
    }

    public function buscarPorId(string $id): ?ProveedorDominio
    {
        $modelo = ProveedorEloquent::find($id);

        return $modelo === null ? null : $this->aDominio($modelo);
    }

    public function listarTodos(): array
    {
        return ProveedorEloquent::orderBy('nombre')
            ->get()
            ->map(fn (ProveedorEloquent $m) => $this->aDominio($m))
            ->all();
    }

    private function aDominio(ProveedorEloquent $modelo): ProveedorDominio
    {
        return new ProveedorDominio(
            id: $modelo->id,
            nombre: $modelo->nombre,
            documento: $modelo->documento,
            telefono: $modelo->telefono,
            sector: $modelo->sector,
            entregaDirectaEnPlanta: $modelo->entrega_directa_en_planta,
            numeroVacas: $modelo->numero_vacas,
            calificacion: $modelo->calificacion,
            activo: $modelo->activo,
        );
    }
}
