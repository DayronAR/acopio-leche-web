<?php

declare(strict_types=1);

namespace App\Application\Reclamos;

use App\Application\Liquidaciones\GenerarLiquidacionSemanal;
use App\Domain\Enums\EstadoReclamo;
use App\Domain\Enums\TipoReclamo;
use App\Domain\Exceptions\ReclamoInvalidoException;
use App\Infrastructure\Persistence\Eloquent\Entrega;
use App\Infrastructure\Persistence\Eloquent\Liquidacion;
use App\Infrastructure\Persistence\Eloquent\Reclamo;
use Illuminate\Support\Facades\DB;

/**
 * El ADMINISTRADOR acepta o rechaza un reclamo, siempre con una respuesta para el productor.
 *
 * Aceptar uno de LITROS corrige los litros de la entrega (el valor anterior queda en
 * `litros_registrados` del reclamo) y, si esa semana ya tenía liquidación SIN pagos, la vuelve a
 * calcular con GenerarLiquidacionSemanal. Si ya se pagó, no se toca: el resultado lo dice para
 * que el ajuste se haga a mano (no hay devoluciones ni pagos extra automáticos).
 */
final readonly class ResolverReclamo
{
    public function __construct(
        private GenerarLiquidacionSemanal $generarLiquidacion,
    ) {}

    /** @return string resumen de lo que pasó, para mostrárselo al administrador */
    public function ejecutar(string $reclamoId, bool $aceptar, string $respuesta, string $administradorId): string
    {
        $reclamo = Reclamo::find($reclamoId)
            ?? throw new ReclamoInvalidoException('reclamo', 'El reclamo no existe.');

        if ($reclamo->estado !== EstadoReclamo::PENDIENTE) {
            throw new ReclamoInvalidoException('reclamo', 'Este reclamo ya fue resuelto.');
        }
        if (trim($respuesta) === '') {
            throw new ReclamoInvalidoException('respuesta', 'Escribe una respuesta para el productor.');
        }

        return DB::transaction(function () use ($reclamo, $aceptar, $respuesta, $administradorId) {
            $resumen = $aceptar ? 'Reclamo aceptado.' : 'Reclamo rechazado.';

            if ($aceptar && $reclamo->tipo === TipoReclamo::LITROS) {
                $resumen = $this->corregirLitros($reclamo);
            }

            $reclamo->forceFill([
                'estado' => $aceptar ? EstadoReclamo::ACEPTADO : EstadoReclamo::RECHAZADO,
                'respuesta' => trim($respuesta),
                'resuelto_por' => $administradorId,
                'resuelto_en' => now(),
            ])->save();

            return $resumen;
        });
    }

    private function corregirLitros(Reclamo $reclamo): string
    {
        $entrega = Entrega::findOrFail($reclamo->entrega_id);
        $entrega->volumen_litros = $reclamo->litros_reclamados;
        $entrega->save();

        $litros = number_format((float) $reclamo->litros_reclamados, 2);
        $fecha = $entrega->fecha->toDateString();

        $liquidacion = Liquidacion::where('proveedor_id', $entrega->proveedor_id)
            ->whereDate('semana_inicio', '<=', $fecha)
            ->whereDate('semana_inicio', '>=', $entrega->fecha->copy()->subDays(6)->toDateString())
            ->first();

        if ($liquidacion === null) {
            return "Entrega corregida a {$litros} L. Esa semana todavía no se liquidó: entrará con los litros nuevos.";
        }

        if ($liquidacion->pagos()->exists()) {
            return "Entrega corregida a {$litros} L, pero la liquidación de esa semana ya se pagó: la diferencia hay que ajustarla a mano.";
        }

        $this->generarLiquidacion->ejecutar(
            $entrega->proveedor_id,
            \DateTimeImmutable::createFromInterface($liquidacion->semana_inicio),
        );

        return "Entrega corregida a {$litros} L y liquidación de esa semana recalculada.";
    }
}
