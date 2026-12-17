<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\AnalisisCalidad as AnalisisCalidadDominio;
use App\Domain\Repositories\AnalisisCalidadRepositorio;
use App\Domain\ResultadoAnalisis\Adulterada;
use App\Domain\ResultadoAnalisis\FueraDeRango;
use App\Domain\ResultadoAnalisis\Normal;
use App\Domain\ResultadoAnalisis\ResultadoAnalisis;
use App\Infrastructure\Persistence\Eloquent\AnalisisCalidad as AnalisisCalidadEloquent;

final class AnalisisCalidadRepositorioEloquent implements AnalisisCalidadRepositorio
{
    public function guardar(AnalisisCalidadDominio $analisis): void
    {
        $modelo = AnalisisCalidadEloquent::find($analisis->id) ?? new AnalisisCalidadEloquent();

        $modelo->id = $analisis->id;
        $modelo->entrega_id = $analisis->entregaId;
        $modelo->tecnico_id = $analisis->tecnicoId;
        $modelo->fecha = $analisis->fecha;
        $modelo->criterio_seleccion = $analisis->criterioSeleccion;
        $modelo->origen_dato = $analisis->origenDato;
        $modelo->firma_productor_presente = $analisis->firmaProductorPresente;

        $this->aplanarResultado($modelo, $analisis->resultado);

        $modelo->save();
    }

    private function aplanarResultado(AnalisisCalidadEloquent $modelo, ResultadoAnalisis $resultado): void
    {
        $modelo->resultado_tipo = match (true) {
            $resultado instanceof Normal => 'NORMAL',
            $resultado instanceof FueraDeRango => 'FUERA_DE_RANGO',
            $resultado instanceof Adulterada => 'ADULTERADA',
            default => throw new \LogicException('ResultadoAnalisis no manejado: '.$resultado::class),
        };

        $modelo->resultado_densidad = $resultado instanceof Normal ? $resultado->densidad : null;
        $modelo->resultado_acidez = $resultado instanceof Normal ? $resultado->acidez : null;
        $modelo->resultado_grasa = $resultado instanceof Normal ? $resultado->grasa : null;
        $modelo->resultado_proteina = $resultado instanceof Normal ? $resultado->proteina : null;
        $modelo->resultado_lactosa = $resultado instanceof Normal ? $resultado->lactosa : null;
        $modelo->resultado_temperatura = $resultado instanceof Normal ? $resultado->temperatura : null;
        $modelo->resultado_ph = $resultado instanceof Normal ? $resultado->ph : null;

        $modelo->resultado_motivo = $resultado instanceof FueraDeRango ? $resultado->motivo->value : null;
        $modelo->resultado_valor_medido = $resultado instanceof FueraDeRango ? $resultado->valorMedido : null;
        $modelo->resultado_rango_min = $resultado instanceof FueraDeRango ? $resultado->rangoMin : null;
        $modelo->resultado_rango_max = $resultado instanceof FueraDeRango ? $resultado->rangoMax : null;

        $modelo->resultado_indicio = $resultado instanceof Adulterada ? $resultado->indicio : null;
        $modelo->resultado_porcentaje_agua = $resultado instanceof Adulterada ? $resultado->porcentajeAgua : null;
    }
}
