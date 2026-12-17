<?php

declare(strict_types=1);

namespace App\Application\ProductosVenta;

use App\Domain\Enums\EstadoProductoVenta;
use App\Domain\Enums\TipoAfectacionIgv;
use App\Domain\Enums\UnidadMedida;
use App\Domain\Exceptions\OrigenInactivoException;
use App\Domain\Exceptions\RegistroNoEncontradoException;
use App\Domain\ProductoVenta;
use App\Domain\Repositories\ProductoVentaRepositorio;
use App\Domain\Repositories\RecetaRepositorio;
use Illuminate\Support\Str;

/**
 * Crea o actualiza el ProductoVenta vinculado a una receta — se llama desde la Ficha técnica de
 * la receta (App\Livewire\Recetas\Ficha) al guardar su precio. Si la receta todavía no tiene un
 * producto de venta, lo crea (nombre = el de la receta, unidad de medida UNIDAD por defecto,
 * con el stock de lo que ya se produjo de esa receta — SumarProduccionesSinStock); si ya tiene
 * uno, lo actualiza sin tocar su stock.
 */
final readonly class GuardarProductoVenta
{
    public function __construct(
        private ProductoVentaRepositorio $productos,
        private RecetaRepositorio $recetas,
        private SumarProduccionesSinStock $sumarProducciones,
    ) {}

    public function ejecutar(
        string $recetaId,
        float $precioUnitario,
        float $precioMayorista,
        int $cantidadMinimaMayorista,
        TipoAfectacionIgv $tipoAfectacionIgv,
    ): ProductoVenta {
        $receta = $this->recetas->buscarPorId($recetaId)
            ?? throw new RegistroNoEncontradoException('la receta', $recetaId);

        if (! $receta->activa) {
            throw new OrigenInactivoException('la receta', $receta->nombreProducto);
        }

        $actual = $this->productos->buscarPorRecetaId($recetaId);

        $productoVenta = new ProductoVenta(
            id: $actual->id ?? (string) Str::uuid(),
            nombre: $receta->nombreProducto,
            unidadMedida: $actual->unidadMedida ?? UnidadMedida::UNIDAD,
            estado: EstadoProductoVenta::CONFIGURADO,
            recetaId: $recetaId,
            stockPropio: $actual->stockPropio ?? 0,
            precioUnitario: $precioUnitario,
            precioMayorista: $precioMayorista,
            cantidadMinimaMayorista: $cantidadMinimaMayorista,
            tipoAfectacionIgv: $tipoAfectacionIgv,
        );

        $this->productos->guardar($productoVenta);

        return $actual === null ? $this->sumarProducciones->ejecutar($productoVenta) : $productoVenta;
    }
}
