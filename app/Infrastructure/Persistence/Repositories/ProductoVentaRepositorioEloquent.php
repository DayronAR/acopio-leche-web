<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\ProductoVenta as ProductoVentaDominio;
use App\Domain\Repositories\ProductoVentaRepositorio;
use App\Infrastructure\Persistence\Eloquent\ProductoVenta as ProductoVentaEloquent;

final class ProductoVentaRepositorioEloquent implements ProductoVentaRepositorio
{
    public function guardar(ProductoVentaDominio $producto): void
    {
        $modelo = ProductoVentaEloquent::find($producto->id) ?? new ProductoVentaEloquent;

        $modelo->id = $producto->id;
        $modelo->nombre = $producto->nombre;
        $modelo->unidad_medida = $producto->unidadMedida;
        $modelo->estado = $producto->estado;
        $modelo->receta_id = $producto->recetaId;
        $modelo->stock_propio = $producto->stockPropio;
        $modelo->precio_unitario = $producto->precioUnitario;
        $modelo->precio_mayorista = $producto->precioMayorista;
        $modelo->cantidad_minima_mayorista = $producto->cantidadMinimaMayorista;
        $modelo->tipo_afectacion_igv = $producto->tipoAfectacionIgv;
        $modelo->save();
    }

    public function buscarPorId(string $id): ?ProductoVentaDominio
    {
        $modelo = ProductoVentaEloquent::find($id);

        return $modelo === null ? null : $this->aDominio($modelo);
    }

    public function buscarPorRecetaId(string $recetaId): ?ProductoVentaDominio
    {
        $modelo = ProductoVentaEloquent::where('receta_id', $recetaId)->first();

        return $modelo === null ? null : $this->aDominio($modelo);
    }

    public function listarTodos(): array
    {
        return ProductoVentaEloquent::orderBy('nombre')
            ->get()
            ->map(fn (ProductoVentaEloquent $m) => $this->aDominio($m))
            ->all();
    }

    private function aDominio(ProductoVentaEloquent $modelo): ProductoVentaDominio
    {
        return new ProductoVentaDominio(
            id: $modelo->id,
            nombre: $modelo->nombre,
            unidadMedida: $modelo->unidad_medida,
            estado: $modelo->estado,
            recetaId: $modelo->receta_id,
            stockPropio: $modelo->stock_propio,
            precioUnitario: $modelo->precio_unitario,
            precioMayorista: $modelo->precio_mayorista,
            cantidadMinimaMayorista: $modelo->cantidad_minima_mayorista,
            tipoAfectacionIgv: $modelo->tipo_afectacion_igv,
        );
    }
}
