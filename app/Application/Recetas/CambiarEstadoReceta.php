<?php

declare(strict_types=1);

namespace App\Application\Recetas;

use App\Domain\Exceptions\InsumoInactivoException;
use App\Domain\Exceptions\RegistroNoEncontradoException;
use App\Domain\Receta;
use App\Domain\Repositories\InsumoLacteoRepositorio;
use App\Domain\Repositories\RecetaRepositorio;

final readonly class CambiarEstadoReceta
{
    public function __construct(
        private RecetaRepositorio $recetas,
        private InsumoLacteoRepositorio $insumos,
    ) {}

    public function ejecutar(string $id, bool $activa): void
    {
        $receta = $this->recetas->buscarPorId($id);

        if ($receta === null) {
            throw new RegistroNoEncontradoException('la receta', $id);
        }

        // Reactivar no puede dejar una receta activa referenciando un insumo dado de baja.
        if ($activa) {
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

        $this->recetas->guardar(new Receta(
            id: $receta->id,
            nombreProducto: $receta->nombreProducto,
            categoria: $receta->categoria,
            tiempoPreparacionMinutos: $receta->tiempoPreparacionMinutos,
            tiempoProcesoMinutos: $receta->tiempoProcesoMinutos,
            temperaturaConservacion: $receta->temperaturaConservacion,
            ingredientes: $receta->ingredientes,
            activa: $activa,
            esDemostracion: $receta->esDemostracion,
        ));
    }
}
