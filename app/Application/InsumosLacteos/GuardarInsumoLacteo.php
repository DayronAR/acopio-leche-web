<?php

declare(strict_types=1);

namespace App\Application\InsumosLacteos;

use App\Domain\Enums\OrigenIngresoInsumo;
use App\Domain\Enums\UnidadMedida;
use App\Domain\Exceptions\RegistroNoEncontradoException;
use App\Domain\InsumoLacteo;
use App\Domain\Repositories\InsumoLacteoRepositorio;
use Illuminate\Support\Str;

/**
 * Alta y edición del catálogo de un insumo: nombre, unidad, precio y stock mínimo. Nunca toca
 * `cantidadDisponible` ni `activo` — el stock solo cambia con un movimiento (ver
 * RegistrarIngresoInsumo) y el estado con DarDeBajaInsumo/ReactivarInsumo, para que ambos
 * siempre queden explicados por una acción explícita.
 *
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): `origenIngreso` solo se
 * usa al CREAR (id=null) — en edición se ignora lo que llegue y se conserva `$actual->origenIngreso`,
 * porque es fijo desde el alta (ver App\Domain\InsumoLacteo).
 */
final readonly class GuardarInsumoLacteo
{
    public function __construct(
        private InsumoLacteoRepositorio $insumos,
    ) {}

    public function ejecutar(
        ?string $id,
        string $nombreInsumo,
        UnidadMedida $unidadMedida,
        float $precioPorUnidad,
        float $stockMinimo,
        OrigenIngresoInsumo $origenIngreso = OrigenIngresoInsumo::COMPRA,
    ): InsumoLacteo {
        $actual = $id === null ? null : $this->insumos->buscarPorId($id);

        if ($id !== null && $actual === null) {
            throw new RegistroNoEncontradoException('el insumo', $id);
        }

        $insumo = new InsumoLacteo(
            id: $id ?? (string) Str::uuid(),
            nombreInsumo: $nombreInsumo,
            cantidadDisponible: $actual?->cantidadDisponible ?? 0.0,
            unidadMedida: $unidadMedida,
            precioPorUnidad: $precioPorUnidad,
            stockMinimo: $stockMinimo,
            activo: $actual?->activo ?? true,
            fechaIngreso: $actual?->fechaIngreso ?? new \DateTimeImmutable,
            origenIngreso: $actual?->origenIngreso ?? $origenIngreso,
        );

        $this->insumos->guardar($insumo);

        return $insumo;
    }
}
