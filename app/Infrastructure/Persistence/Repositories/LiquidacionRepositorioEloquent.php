<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Liquidacion as LiquidacionDominio;
use App\Domain\Repositories\LiquidacionRepositorio;
use App\Infrastructure\Persistence\Eloquent\Liquidacion as LiquidacionEloquent;

final class LiquidacionRepositorioEloquent implements LiquidacionRepositorio
{
    public function guardar(LiquidacionDominio $liquidacion): void
    {
        $modelo = LiquidacionEloquent::find($liquidacion->id) ?? new LiquidacionEloquent();

        $modelo->id = $liquidacion->id;
        $modelo->proveedor_id = $liquidacion->proveedorId;
        $modelo->semana_inicio = $liquidacion->semanaInicio;
        $modelo->litros_aceptados = $liquidacion->litrosAceptados;
        $modelo->monto_bruto = $liquidacion->montoBruto;
        $modelo->monto_final = $liquidacion->montoFinal;
        $modelo->tiene_sancion_pendiente_de_monto = $liquidacion->tieneSancionPendienteDeMonto;
        $modelo->fecha_pago = $liquidacion->fechaPago;
        $modelo->generada_automaticamente = $liquidacion->generadaAutomaticamente;
        $modelo->save();
    }

    public function buscarPorId(string $id): ?LiquidacionDominio
    {
        $modelo = LiquidacionEloquent::find($id);

        return $modelo === null ? null : $this->aDominio($modelo);
    }

    public function buscarPorProveedorYSemana(string $proveedorId, \DateTimeImmutable $semanaInicio): ?LiquidacionDominio
    {
        $modelo = LiquidacionEloquent::where('proveedor_id', $proveedorId)
            ->whereDate('semana_inicio', $semanaInicio->format('Y-m-d'))
            ->first();

        return $modelo === null ? null : $this->aDominio($modelo);
    }

    public function listarPorSemana(\DateTimeImmutable $semanaInicio): array
    {
        return LiquidacionEloquent::whereDate('semana_inicio', $semanaInicio->format('Y-m-d'))
            ->get()
            ->map(fn (LiquidacionEloquent $m) => $this->aDominio($m))
            ->all();
    }

    private function aDominio(LiquidacionEloquent $modelo): LiquidacionDominio
    {
        return new LiquidacionDominio(
            id: $modelo->id,
            proveedorId: $modelo->proveedor_id,
            semanaInicio: $modelo->semana_inicio->toDateTimeImmutable(),
            litrosAceptados: (float) $modelo->litros_aceptados,
            montoBruto: (float) $modelo->monto_bruto,
            montoFinal: (float) $modelo->monto_final,
            tieneSancionPendienteDeMonto: (bool) $modelo->tiene_sancion_pendiente_de_monto,
            fechaPago: $modelo->fecha_pago->toDateTimeImmutable(),
            generadaAutomaticamente: (bool) $modelo->generada_automaticamente,
        );
    }
}
