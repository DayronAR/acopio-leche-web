<?php

declare(strict_types=1);

namespace App\Domain\Services;

use App\Domain\Enums\MotivoRechazo;
use App\Domain\Enums\ParametroCalidad;
use App\Domain\LecturaCalidad;
use App\Domain\RangoCalidad;
use App\Domain\ResultadoAnalisis\Adulterada;
use App\Domain\ResultadoAnalisis\FueraDeRango;
use App\Domain\ResultadoAnalisis\Normal;
use App\Domain\ResultadoAnalisis\ResultadoAnalisis;

/**
 * Clasifica una LecturaCalidad en la variante de ResultadoAnalisis correspondiente, para el
 * rechazo automático (RF-04/RF-05, "sin aprobación humana"). Traducido desde
 * EvaluadorCalidad.kt, con una diferencia deliberada: allí los rangos están fijos en
 * `RangosPermitidos`; aquí se reciben como parámetro (vienen de RangoCalidadRepositorio,
 * configurables desde la Fase 3) en vez de estar fijos en código.
 *
 * Reglas de clasificación (el orden importa, igual que en Kotlin):
 * 1. Si porcentajeAguaAnadida > 0, es adulteración (RF-13) — prioridad sobre cualquier otro
 *    parámetro fuera de rango.
 * 2. Si no hay adulteración, se revisan densidad/grasa/proteína/lactosa/temperatura/pH en ese
 *    orden fijo; el primero fuera de rango determina el motivo (una Entrega solo guarda un
 *    motivo a la vez).
 * 3. Si ninguno falla, es normal (acidez se guarda en 0.0: no la mide el dispositivo real).
 */
final class EvaluadorCalidad
{
    /** @param array<string, RangoCalidad> $rangos indexado por ParametroCalidad->value */
    public function evaluar(LecturaCalidad $lectura, array $rangos): ResultadoAnalisis
    {
        // Solo se evalúa lo que se midió: un valor que falta no rechaza ni aprueba nada.
        if ($lectura->porcentajeAguaAnadida !== null && $lectura->porcentajeAguaAnadida > 0.0) {
            return new Adulterada(
                indicio: "Agua añadida detectada: {$lectura->porcentajeAguaAnadida} %",
                porcentajeAgua: $lectura->porcentajeAguaAnadida,
            );
        }

        $parametros = [
            [$lectura->densidad, ParametroCalidad::DENSIDAD, MotivoRechazo::DENSIDAD_FUERA_DE_RANGO],
            [$lectura->grasa, ParametroCalidad::GRASA, MotivoRechazo::GRASA_FUERA_DE_RANGO],
            [$lectura->proteina, ParametroCalidad::PROTEINA, MotivoRechazo::PROTEINA_FUERA_DE_RANGO],
            [$lectura->lactosa, ParametroCalidad::LACTOSA, MotivoRechazo::LACTOSA_FUERA_DE_RANGO],
            [$lectura->temperatura, ParametroCalidad::TEMPERATURA, MotivoRechazo::TEMPERATURA_FUERA_DE_RANGO],
            [$lectura->ph, ParametroCalidad::PH, MotivoRechazo::PH_FUERA_DE_RANGO],
        ];

        foreach ($parametros as [$valor, $parametro, $motivo]) {
            $rango = $rangos[$parametro->value] ?? null;

            if ($rango === null || $valor === null) {
                continue;
            }

            if ($valor < $rango->rangoMin || $valor > $rango->rangoMax) {
                return new FueraDeRango(
                    motivo: $motivo,
                    valorMedido: $valor,
                    rangoMin: $rango->rangoMin,
                    rangoMax: $rango->rangoMax,
                );
            }
        }

        return new Normal(
            densidad: $lectura->densidad,
            acidez: 0.0,
            grasa: $lectura->grasa,
            proteina: $lectura->proteina,
            lactosa: $lectura->lactosa,
            temperatura: $lectura->temperatura,
            ph: $lectura->ph,
        );
    }
}
