<?php

declare(strict_types=1);

namespace App\Application\Recetas;

use App\Domain\Exceptions\RegistroNoEncontradoException;
use App\Domain\Repositories\InsumoLacteoRepositorio;
use App\Domain\Repositories\ProductoVentaRepositorio;
use App\Domain\Repositories\RecetaRepositorio;
use App\Domain\ValueObjects\CostosReceta;

/**
 * Resuelve los precios VIGENTES de los insumos de una receta y delega la fórmula pura a
 * CostosReceta::calcular() (App\Domain\ValueObjects) — este caso de uso es solo el punto de
 * entrada con I/O; la lógica de cálculo en sí vive en el dominio, sin repositorios, para poder
 * probarse y reutilizarse (p. ej. desde la futura API) sin repetirla.
 *
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): el precio de venta e IGV
 * ya no viven en la receta — se buscan en su ProductoVenta vinculado, si tiene uno.
 */
final readonly class CalcularCostosReceta
{
    public function __construct(
        private RecetaRepositorio $recetas,
        private InsumoLacteoRepositorio $insumos,
        private ProductoVentaRepositorio $productos,
    ) {}

    public function ejecutar(string $recetaId): CostosReceta
    {
        $receta = $this->recetas->buscarPorId($recetaId);

        if ($receta === null) {
            throw new RegistroNoEncontradoException('la receta', $recetaId);
        }

        $insumosPorId = [];
        foreach ($receta->ingredientes as $ingrediente) {
            $insumosPorId[$ingrediente->insumoId] ??= $this->insumos->buscarPorId($ingrediente->insumoId)
                ?? throw new RegistroNoEncontradoException('el insumo', $ingrediente->insumoId);
        }

        return CostosReceta::calcular(
            $receta,
            $insumosPorId,
            $this->productos->buscarPorRecetaId($recetaId),
            (float) config('comprobantes.tasa_igv'),
        );
    }
}
