<?php

declare(strict_types=1);

namespace App\Application\Inventario;

use App\Domain\Enums\TipoAjusteInventario;
use App\Domain\Exceptions\AjusteDejariaStockNegativoException;
use App\Domain\Exceptions\RegistroNoEncontradoException;
use App\Domain\InsumoLacteo;
use App\Domain\MovimientoInsumo;
use App\Domain\Repositories\InsumoLacteoRepositorio;
use App\Domain\Repositories\MovimientoInsumoRepositorio;
use App\Domain\TipoMovimiento\Ajuste;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): corrige a mano el stock
 * de un insumo (merma, vencimiento, conteo físico) — `cantidadAjuste` es un delta con signo
 * (positivo suma, negativo resta; un conteo físico puede ir en cualquier sentido). Nunca puede
 * dejar el stock en negativo. No toca InsumoLacteo::precioPorUnidad (no es una compra ni una
 * venta).
 */
final readonly class RegistrarAjusteInventario
{
    public function __construct(
        private InsumoLacteoRepositorio $insumos,
        private MovimientoInsumoRepositorio $movimientos,
    ) {}

    public function ejecutar(
        string $insumoId,
        TipoAjusteInventario $tipoAjuste,
        float $cantidadAjuste,
        string $motivo,
        string $usuarioId,
        \DateTimeImmutable $fecha,
    ): InsumoLacteo {
        if ($cantidadAjuste === 0.0) {
            throw new \InvalidArgumentException('La cantidad de un ajuste de inventario no puede ser cero');
        }

        $actual = $this->insumos->buscarPorId($insumoId);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('el insumo', $insumoId);
        }

        $cantidadResultante = $actual->cantidadDisponible + $cantidadAjuste;

        if ($cantidadResultante < 0) {
            throw new AjusteDejariaStockNegativoException($actual->nombreInsumo, $actual->cantidadDisponible, $cantidadAjuste);
        }

        $insumo = new InsumoLacteo(
            id: $actual->id,
            nombreInsumo: $actual->nombreInsumo,
            cantidadDisponible: $cantidadResultante,
            unidadMedida: $actual->unidadMedida,
            precioPorUnidad: $actual->precioPorUnidad,
            stockMinimo: $actual->stockMinimo,
            activo: $actual->activo,
            fechaIngreso: $actual->fechaIngreso,
            origenIngreso: $actual->origenIngreso,
        );

        DB::transaction(function () use ($insumo, $cantidadAjuste, $tipoAjuste, $motivo, $usuarioId, $fecha) {
            $this->insumos->guardar($insumo);

            $this->movimientos->guardar(new MovimientoInsumo(
                id: (string) Str::uuid(),
                insumoId: $insumo->id,
                cantidad: abs($cantidadAjuste),
                tipo: new Ajuste(tipoAjuste: $tipoAjuste, esIncremento: $cantidadAjuste >= 0, motivo: $motivo, usuarioId: $usuarioId),
                fecha: $fecha,
            ));
        });

        return $insumo;
    }
}
