<?php

declare(strict_types=1);

namespace App\Application\InsumosLacteos;

use App\Domain\Enums\TipoEventoInsumo;
use App\Domain\EventoEstadoInsumo;
use App\Domain\Exceptions\RegistroNoEncontradoException;
use App\Domain\Exceptions\TransicionEstadoInsumoInvalidaException;
use App\Domain\InsumoLacteo;
use App\Domain\Repositories\EventoEstadoInsumoRepositorio;
use App\Domain\Repositories\InsumoLacteoRepositorio;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Reactiva un insumo dado de baja: vuelve a estar disponible para nuevas recetas y producciones.
 * No repone ni toca el stock (quedó tal cual al momento de la baja).
 */
final readonly class ReactivarInsumo
{
    public function __construct(
        private InsumoLacteoRepositorio $insumos,
        private EventoEstadoInsumoRepositorio $eventos,
    ) {}

    public function ejecutar(string $id, string $usuarioId): void
    {
        $insumo = $this->insumos->buscarPorId($id);

        if ($insumo === null) {
            throw new RegistroNoEncontradoException('el insumo', $id);
        }

        if ($insumo->activo) {
            throw new TransicionEstadoInsumoInvalidaException($insumo->nombreInsumo, activoActual: true);
        }

        DB::transaction(function () use ($insumo, $usuarioId) {
            $this->insumos->guardar(new InsumoLacteo(
                id: $insumo->id,
                nombreInsumo: $insumo->nombreInsumo,
                cantidadDisponible: $insumo->cantidadDisponible,
                unidadMedida: $insumo->unidadMedida,
                precioPorUnidad: $insumo->precioPorUnidad,
                stockMinimo: $insumo->stockMinimo,
                activo: true,
                fechaIngreso: $insumo->fechaIngreso,
                origenIngreso: $insumo->origenIngreso,
            ));

            $this->eventos->guardar(new EventoEstadoInsumo(
                id: (string) Str::uuid(),
                insumoId: $insumo->id,
                tipo: TipoEventoInsumo::REACTIVACION,
                usuarioId: $usuarioId,
                fecha: new \DateTimeImmutable,
            ));
        });
    }
}
