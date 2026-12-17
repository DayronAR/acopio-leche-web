<?php

declare(strict_types=1);

namespace App\Application\InsumosLacteos;

use App\Domain\Enums\OrigenIngresoInsumo;
use App\Domain\Exceptions\InsumoInactivoException;
use App\Domain\Exceptions\InsumoOrigenIncorrectoException;
use App\Domain\Exceptions\RegistroNoEncontradoException;
use App\Domain\InsumoLacteo;
use App\Domain\MovimientoInsumo;
use App\Domain\Repositories\InsumoLacteoRepositorio;
use App\Domain\Repositories\MovimientoInsumoRepositorio;
use App\Domain\TipoMovimiento\IngresoAcopio;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): entra cantidad de un
 * insumo de origen ACOPIO (la leche) — nunca por Compras. A diferencia de RegistrarCompra, el
 * precio REEMPLAZA al vigente en vez de recalcular un promedio ponderado (el precio de la leche
 * normalmente lo fija PrecioTemporada por temporada, no cada ingreso puntual) — mismo
 * comportamiento que RegistrarIngresoInsumo ya tenía antes de la Fase 2.
 */
final readonly class RegistrarIngresoDesdeAcopio
{
    public function __construct(
        private InsumoLacteoRepositorio $insumos,
        private MovimientoInsumoRepositorio $movimientos,
    ) {}

    public function ejecutar(
        string $insumoId,
        float $cantidad,
        float $precioUnitario,
        \DateTimeImmutable $fecha,
        ?string $notas = null,
    ): InsumoLacteo {
        $actual = $this->insumos->buscarPorId($insumoId);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('el insumo', $insumoId);
        }

        if (! $actual->activo) {
            throw new InsumoInactivoException([$actual->nombreInsumo]);
        }

        if ($actual->origenIngreso !== OrigenIngresoInsumo::ACOPIO) {
            throw new InsumoOrigenIncorrectoException($actual->nombreInsumo, $actual->origenIngreso, OrigenIngresoInsumo::ACOPIO);
        }

        $insumo = new InsumoLacteo(
            id: $actual->id,
            nombreInsumo: $actual->nombreInsumo,
            cantidadDisponible: $actual->cantidadDisponible + $cantidad,
            unidadMedida: $actual->unidadMedida,
            precioPorUnidad: $precioUnitario,
            stockMinimo: $actual->stockMinimo,
            activo: $actual->activo,
            fechaIngreso: $actual->fechaIngreso,
            origenIngreso: $actual->origenIngreso,
        );

        DB::transaction(function () use ($insumo, $cantidad, $precioUnitario, $fecha, $notas) {
            $this->insumos->guardar($insumo);

            $this->movimientos->guardar(new MovimientoInsumo(
                id: (string) Str::uuid(),
                insumoId: $insumo->id,
                cantidad: $cantidad,
                tipo: new IngresoAcopio(precioUnitario: $precioUnitario, notas: $notas),
                fecha: $fecha,
            ));
        });

        return $insumo;
    }
}
