<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Repositories\SancionAplicadaRepositorio;
use App\Domain\SancionAplicada\ReduccionPrecioSemanal;
use App\Domain\SancionAplicada\RetiroPorAdulteracion;
use App\Domain\SancionAplicada\SancionAplicada as SancionAplicadaDominio;
use App\Infrastructure\Persistence\Eloquent\SancionAplicada as SancionAplicadaEloquent;
use Illuminate\Support\Str;

final class SancionAplicadaRepositorioEloquent implements SancionAplicadaRepositorio
{
    public function guardar(SancionAplicadaDominio $sancion): void
    {
        $modelo = match (true) {
            $sancion instanceof ReduccionPrecioSemanal => new SancionAplicadaEloquent([
                'id' => $sancion->id !== '' ? $sancion->id : (string) Str::uuid(),
                'proveedor_id' => $sancion->proveedorId,
                'fecha' => $sancion->fecha,
                'tipo' => 'REDUCCION_PRECIO_SEMANAL',
                'semana_inicio' => $sancion->semanaInicio,
            ]),
            $sancion instanceof RetiroPorAdulteracion => new SancionAplicadaEloquent([
                'id' => $sancion->id !== '' ? $sancion->id : (string) Str::uuid(),
                'proveedor_id' => $sancion->proveedorId,
                'fecha' => $sancion->fecha,
                'tipo' => 'RETIRO_POR_ADULTERACION',
                'monto_multa' => $sancion->montoMulta,
            ]),
            default => throw new \LogicException('SancionAplicada no manejada: '.$sancion::class),
        };

        $modelo->save();
    }

    public function contarAdulteracionesPrevias(string $proveedorId): int
    {
        return SancionAplicadaEloquent::where('proveedor_id', $proveedorId)
            ->whereIn('tipo', ['RETIRO_POR_ADULTERACION', 'REDUCCION_PRECIO_SEMANAL'])
            ->count();
    }

    public function listarPorProveedor(string $proveedorId): array
    {
        return SancionAplicadaEloquent::where('proveedor_id', $proveedorId)
            ->orderBy('fecha', 'desc')
            ->get()
            ->map(fn (SancionAplicadaEloquent $m) => $this->aDominio($m))
            ->all();
    }

    private function aDominio(SancionAplicadaEloquent $modelo): SancionAplicadaDominio
    {
        return match ($modelo->tipo) {
            'REDUCCION_PRECIO_SEMANAL' => new ReduccionPrecioSemanal(
                id: $modelo->id,
                proveedorId: $modelo->proveedor_id,
                fecha: $modelo->fecha->toDateTimeImmutable(),
                semanaInicio: $modelo->semana_inicio->toDateTimeImmutable(),
            ),
            'RETIRO_POR_ADULTERACION' => new RetiroPorAdulteracion(
                id: $modelo->id,
                proveedorId: $modelo->proveedor_id,
                fecha: $modelo->fecha->toDateTimeImmutable(),
                montoMulta: $modelo->monto_multa,
            ),
            default => throw new \LogicException("Tipo de sanción desconocido: {$modelo->tipo}"),
        };
    }
}
