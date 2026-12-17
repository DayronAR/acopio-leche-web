<?php

declare(strict_types=1);

namespace App\Application\Liquidaciones;

use App\Application\Precios\ObtenerPrecioVigente;
use App\Domain\Liquidacion;
use App\Domain\Repositories\EntregaRepositorio;
use App\Domain\Repositories\LiquidacionRepositorio;
use App\Domain\Repositories\SancionAplicadaRepositorio;
use App\Domain\SancionAplicada\ReduccionPrecioSemanal;
use App\Domain\Services\CalculadoraLiquidacion;
use Illuminate\Support\Str;

/**
 * Genera (o regenera) la liquidación semanal de UN proveedor. El monto bruto se suma entrega
 * por entrega, cada una con el precio vigente en SU propia fecha (no un precio único para toda
 * la semana) — si alguna entrega cae en una fecha sin precio vigente, ObtenerPrecioVigente
 * falla de forma visible y esta liquidación específica no se genera.
 */
final readonly class GenerarLiquidacionSemanal
{
    public function __construct(
        private EntregaRepositorio $entregas,
        private LiquidacionRepositorio $liquidaciones,
        private SancionAplicadaRepositorio $sanciones,
        private ObtenerPrecioVigente $obtenerPrecioVigente,
    ) {}

    public function ejecutar(string $proveedorId, \DateTimeImmutable $semanaInicio): Liquidacion
    {
        $semanaFin = $semanaInicio->modify('+6 days');

        $entregasDeLaSemana = $this->entregas->listarAceptadasEnRango($proveedorId, $semanaInicio, $semanaFin);

        $litrosAceptados = 0.0;
        $montoBruto = 0.0;

        foreach ($entregasDeLaSemana as $entrega) {
            $precio = $this->obtenerPrecioVigente->ejecutar($entrega->fecha);
            $litrosAceptados += $entrega->volumenLitros;
            $montoBruto += $entrega->volumenLitros * $precio->precioPorLitro;
        }

        $tieneSancionPendiente = $this->tieneReduccionPendienteEnSemana($proveedorId, $semanaInicio);

        $existente = $this->liquidaciones->buscarPorProveedorYSemana($proveedorId, $semanaInicio);

        $liquidacion = CalculadoraLiquidacion::calcular(
            id: $existente?->id ?? (string) Str::uuid(),
            proveedorId: $proveedorId,
            semanaInicio: $semanaInicio,
            litrosAceptados: $litrosAceptados,
            montoBruto: $montoBruto,
            tieneSancionReduccionPendiente: $tieneSancionPendiente,
            generadaAutomaticamente: true,
        );

        $this->liquidaciones->guardar($liquidacion);

        return $liquidacion;
    }

    private function tieneReduccionPendienteEnSemana(string $proveedorId, \DateTimeImmutable $semanaInicio): bool
    {
        foreach ($this->sanciones->listarPorProveedor($proveedorId) as $sancion) {
            if ($sancion instanceof ReduccionPrecioSemanal && $sancion->semanaInicio->format('Y-m-d') === $semanaInicio->format('Y-m-d')) {
                return true;
            }
        }

        return false;
    }
}
