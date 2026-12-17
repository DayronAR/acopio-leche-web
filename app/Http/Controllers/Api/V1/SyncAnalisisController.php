<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Calidad\RegistrarAnalisisCalidad;
use App\Domain\Enums\CriterioAnalisis;
use App\Domain\Enums\OrigenDatoAnalisis;
use App\Domain\LecturaCalidad;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SubirAnalisisApiRequest;
use App\Infrastructure\Persistence\Eloquent\AnalisisCalidad as AnalisisCalidadEloquent;
use App\Infrastructure\Persistence\Eloquent\Entrega as EntregaEloquent;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Subida de un análisis de calidad registrado en la app móvil (docs/api-contrato.md, Fase 6). El
 * servidor vuelve a clasificar la lectura con SUS rangos (RegistrarAnalisisCalidad) y aplica el
 * estado de la entrega y las sanciones — así un análisis da el mismo resultado se registre en la
 * web o en la app. Idempotente por id: reenviar el mismo análisis no lo registra dos veces ni
 * repite una sanción.
 */
final class SyncAnalisisController extends Controller
{
    /** `entregas.estado_tipo` → catálogo `estado_tipo` del contrato (mismo que la subida de entregas). */
    private const ESTADO_A_CONTRATO = [
        'Pendiente' => 'PENDIENTE',
        'Aceptada' => 'ACEPTADA',
        'Rechazada' => 'RECHAZADA',
        'NoRecogida' => 'NO_RECOGIDA',
        'EnTransitoAPlanta' => 'EN_TRANSITO',
        'Liquidada' => 'LIQUIDADA',
        'Cancelada' => 'CANCELADA',
    ];

    public function __construct(
        private readonly RegistrarAnalisisCalidad $registrarAnalisis,
    ) {}

    public function analisis(SubirAnalisisApiRequest $request): JsonResponse
    {
        $datos = $request->validated();

        $existente = AnalisisCalidadEloquent::find($datos['id']);
        if ($existente !== null) {
            return $this->respuesta($existente, aplicado: false);
        }

        // 422 y no 404: la app trata un 404 como "el servidor todavía no tiene este endpoint".
        $entrega = EntregaEloquent::find($datos['entrega_id']);
        if ($entrega === null) {
            throw ValidationException::withMessages([
                'entrega_id' => 'La entrega todavía no está en el servidor. Sincroniza primero la entrega desde el teléfono del acopiador.',
            ]);
        }

        if ($entrega->analisisCalidad()->exists()) {
            throw ValidationException::withMessages([
                'entrega_id' => 'Esta entrega ya tiene un análisis de calidad registrado.',
            ]);
        }

        $lectura = $datos['lectura'];

        $this->registrarAnalisis->ejecutar(
            entregaId: $datos['entrega_id'],
            tecnicoId: (string) $request->user()->id,
            fecha: Carbon::parse($datos['fecha'])->setTimezone(config('app.timezone'))->toDateTimeImmutable(),
            lectura: new LecturaCalidad(
                // Cada valor es opcional: se evalúan solo los que se midieron.
                densidad: isset($lectura['densidad']) ? (float) $lectura['densidad'] : null,
                grasa: isset($lectura['grasa']) ? (float) $lectura['grasa'] : null,
                proteina: isset($lectura['proteina']) ? (float) $lectura['proteina'] : null,
                lactosa: isset($lectura['lactosa']) ? (float) $lectura['lactosa'] : null,
                temperatura: isset($lectura['temperatura']) ? (float) $lectura['temperatura'] : null,
                ph: isset($lectura['ph']) ? (float) $lectura['ph'] : null,
                porcentajeAguaAnadida: isset($lectura['porcentaje_agua_anadida']) ? (float) $lectura['porcentaje_agua_anadida'] : null,
            ),
            // Ya no se pregunta en la app: sin criterio, "manual".
            criterioSeleccion: CriterioAnalisis::tryFrom((string) ($datos['criterio_seleccion'] ?? '')) ?? CriterioAnalisis::MANUAL,
            origenDato: OrigenDatoAnalisis::from($datos['origen_dato']),
            firmaProductorPresente: (bool) $datos['firma_productor_presente'],
            id: $datos['id'],
        );

        return $this->respuesta(AnalisisCalidadEloquent::findOrFail($datos['id']), aplicado: true);
    }

    private function respuesta(AnalisisCalidadEloquent $analisis, bool $aplicado): JsonResponse
    {
        return response()->json([
            'id' => $analisis->id,
            'entrega_id' => $analisis->entrega_id,
            'resultado_tipo' => $analisis->resultado_tipo,
            'estado_entrega' => self::ESTADO_A_CONTRATO[EntregaEloquent::find($analisis->entrega_id)?->estado_tipo] ?? null,
            'aplicado' => $aplicado,
        ]);
    }
}
