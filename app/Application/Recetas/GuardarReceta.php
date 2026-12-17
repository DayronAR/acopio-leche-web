<?php

declare(strict_types=1);

namespace App\Application\Recetas;

use App\Domain\Enums\CategoriaProductoDerivado;
use App\Domain\Exceptions\InsumoInactivoException;
use App\Domain\Exceptions\RegistroNoEncontradoException;
use App\Domain\IngredienteReceta;
use App\Domain\Receta;
use App\Domain\Repositories\InsumoLacteoRepositorio;
use App\Domain\Repositories\RecetaRepositorio;
use Illuminate\Support\Str;

/**
 * Alta y edición de una receta, con su tabla de ingredientes completa (se reemplaza entera en
 * cada guardado, igual que RutaAcopio con sus paradas — no hay "editar un ingrediente suelto").
 * El costo NO se calcula ni se guarda aquí: eso lo hace CalcularCostosReceta, bajo demanda, con
 * los precios vigentes.
 *
 * `esDemostracion` no es un parámetro aquí a propósito: el formulario nunca la marca, solo se
 * preserva de $actual (igual que `activa`) — una receta de ejemplo sigue siéndolo aunque se
 * edite; para sembrar una nueva, ver RecetaDemoSeeder (construye la Receta directo, sin pasar
 * por este caso de uso).
 */
final readonly class GuardarReceta
{
    public function __construct(
        private RecetaRepositorio $recetas,
        private InsumoLacteoRepositorio $insumos,
    ) {}

    /** @param list<array{insumoId: string, cantidad: float}> $ingredientes */
    public function ejecutar(
        ?string $id,
        string $nombreProducto,
        CategoriaProductoDerivado $categoria,
        int $tiempoPreparacionMinutos,
        int $tiempoProcesoMinutos,
        string $temperaturaConservacion,
        array $ingredientes,
    ): Receta {
        $actual = $id === null ? null : $this->recetas->buscarPorId($id);

        if ($id !== null && $actual === null) {
            throw new RegistroNoEncontradoException('la receta', $id);
        }

        $receta = new Receta(
            id: $id ?? (string) Str::uuid(),
            nombreProducto: $nombreProducto,
            categoria: $categoria,
            tiempoPreparacionMinutos: $tiempoPreparacionMinutos,
            tiempoProcesoMinutos: $tiempoProcesoMinutos,
            temperaturaConservacion: $temperaturaConservacion,
            ingredientes: array_map(
                fn (array $i) => new IngredienteReceta(
                    id: (string) Str::uuid(),
                    insumoId: $i['insumoId'],
                    cantidad: $i['cantidad'],
                ),
                $ingredientes,
            ),
            activa: $actual?->activa ?? true,
            esDemostracion: $actual?->esDemostracion ?? false,
        );

        // Una receta ACTIVA nunca puede quedar referenciando un insumo dado de baja (si queda
        // inactiva, se permite: es el único caso en que se puede editar una receta que arrastra
        // un insumo inactivo sin tener que quitarlo primero).
        if ($receta->activa) {
            $this->rechazarSiHayInsumosInactivos($receta);
        }

        $this->recetas->guardar($receta);

        return $receta;
    }

    private function rechazarSiHayInsumosInactivos(Receta $receta): void
    {
        $nombresInactivos = [];

        foreach ($receta->ingredientes as $ingrediente) {
            $insumo = $this->insumos->buscarPorId($ingrediente->insumoId)
                ?? throw new RegistroNoEncontradoException('el insumo', $ingrediente->insumoId);

            if (! $insumo->activo) {
                $nombresInactivos[] = $insumo->nombreInsumo;
            }
        }

        if ($nombresInactivos !== []) {
            throw new InsumoInactivoException($nombresInactivos);
        }
    }
}
