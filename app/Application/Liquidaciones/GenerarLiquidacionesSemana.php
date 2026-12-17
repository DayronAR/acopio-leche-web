<?php

declare(strict_types=1);

namespace App\Application\Liquidaciones;

use App\Domain\Exceptions\PrecioNoVigenteException;
use App\Domain\Repositories\EntregaRepositorio;

/**
 * Genera la liquidación de todos los proveedores con entregas aceptadas en la semana. Un
 * proveedor sin precio vigente en alguna fecha no bloquea a los demás: su fallo se reporta de
 * forma visible en el resultado, nunca en silencio.
 */
final readonly class GenerarLiquidacionesSemana
{
    public function __construct(
        private EntregaRepositorio $entregas,
        private GenerarLiquidacionSemanal $generarUna,
    ) {}

    /** @return list<ResultadoGeneracionLiquidacion> */
    public function ejecutar(\DateTimeImmutable $semanaInicio): array
    {
        $semanaFin = $semanaInicio->modify('+6 days');
        $proveedorIds = $this->entregas->listarProveedorIdsConEntregasAceptadasEnRango($semanaInicio, $semanaFin);

        $resultados = [];

        foreach ($proveedorIds as $proveedorId) {
            try {
                $liquidacion = $this->generarUna->ejecutar($proveedorId, $semanaInicio);
                $resultados[] = ResultadoGeneracionLiquidacion::exito($proveedorId, $liquidacion);
            } catch (PrecioNoVigenteException $e) {
                $resultados[] = ResultadoGeneracionLiquidacion::fallo($proveedorId, $e->getMessage());
            }
        }

        return $resultados;
    }
}
