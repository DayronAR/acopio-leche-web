<?php

declare(strict_types=1);

namespace App\Application\InsumosLacteos;

use App\Domain\Enums\TipoEventoInsumo;
use App\Domain\EventoEstadoInsumo;
use App\Domain\Exceptions\ConfirmacionStockRequeridaException;
use App\Domain\Exceptions\InsumoEnRecetasActivasException;
use App\Domain\Exceptions\RegistroNoEncontradoException;
use App\Domain\Exceptions\TransicionEstadoInsumoInvalidaException;
use App\Domain\InsumoLacteo;
use App\Domain\Receta;
use App\Domain\Repositories\EventoEstadoInsumoRepositorio;
use App\Domain\Repositories\InsumoLacteoRepositorio;
use App\Domain\Repositories\RecetaRepositorio;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Baja lógica de un insumo (nunca se borra: ver App\Domain\Repositories\InsumoLacteoRepositorio).
 * Un insumo dado de baja no puede volver a usarse en recetas ni producciones nuevas (la
 * invariante se hace cumplir en GuardarReceta, CambiarEstadoReceta y RegistrarProduccionDerivado,
 * no aquí), pero sigue apareciendo con su nombre en el historial existente.
 *
 * No genera ningún movimiento de ajuste de stock: si hay cantidad disponible, exige que la
 * llamada venga con `confirmarConStock: true` (la UI ya mostró la cantidad y unidad exactas).
 */
final readonly class DarDeBajaInsumo
{
    public function __construct(
        private InsumoLacteoRepositorio $insumos,
        private RecetaRepositorio $recetas,
        private EventoEstadoInsumoRepositorio $eventos,
    ) {}

    public function ejecutar(string $id, string $usuarioId, bool $confirmarConStock = false): void
    {
        $insumo = $this->insumos->buscarPorId($id);

        if ($insumo === null) {
            throw new RegistroNoEncontradoException('el insumo', $id);
        }

        if (! $insumo->activo) {
            throw new TransicionEstadoInsumoInvalidaException($insumo->nombreInsumo, activoActual: false);
        }

        $recetasActivas = $this->recetas->listarActivasQueUsanInsumo($id);

        if ($recetasActivas !== []) {
            throw new InsumoEnRecetasActivasException(
                array_map(fn (Receta $r) => $r->nombreProducto, $recetasActivas),
            );
        }

        if ($insumo->cantidadDisponible > 0 && ! $confirmarConStock) {
            throw new ConfirmacionStockRequeridaException($insumo->cantidadDisponible, $insumo->unidadMedida);
        }

        DB::transaction(function () use ($insumo, $usuarioId) {
            $this->insumos->guardar(new InsumoLacteo(
                id: $insumo->id,
                nombreInsumo: $insumo->nombreInsumo,
                cantidadDisponible: $insumo->cantidadDisponible,
                unidadMedida: $insumo->unidadMedida,
                precioPorUnidad: $insumo->precioPorUnidad,
                stockMinimo: $insumo->stockMinimo,
                activo: false,
                fechaIngreso: $insumo->fechaIngreso,
                origenIngreso: $insumo->origenIngreso,
            ));

            $this->eventos->guardar(new EventoEstadoInsumo(
                id: (string) Str::uuid(),
                insumoId: $insumo->id,
                tipo: TipoEventoInsumo::BAJA,
                usuarioId: $usuarioId,
                fecha: new \DateTimeImmutable,
            ));
        });
    }
}
