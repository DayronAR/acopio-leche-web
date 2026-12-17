<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Pagos\RegistrarPago;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SubirPagoApiRequest;
use App\Infrastructure\Persistence\Eloquent\Liquidacion;
use App\Infrastructure\Persistence\Eloquent\PagoEntrega;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Subida de un pago registrado en la app (docs/api-contrato.md, Fase 10), con el mismo caso de
 * uso que la pantalla web de Pagos. Idempotente por id: el teléfono lo reintenta si pierde la
 * respuesta. El encargado es siempre el usuario autenticado, nunca un dato que mande la app.
 */
final class SyncPagosController extends Controller
{
    public function pago(SubirPagoApiRequest $request, RegistrarPago $casoDeUso): JsonResponse
    {
        $datos = $request->validated();

        $existente = PagoEntrega::find($datos['id']);
        if ($existente !== null) {
            return response()->json(['id' => $existente->id, 'liquidacion_id' => $existente->liquidacion_id, 'aplicado' => false]);
        }

        // 422 y no 404: la app trata un 404 como "el servidor todavía no tiene este endpoint".
        $liquidacion = Liquidacion::find($datos['liquidacion_id']);
        if ($liquidacion === null) {
            throw ValidationException::withMessages([
                'liquidacion_id' => 'Esa liquidación no existe en el servidor. Actualiza los datos y vuelve a registrar el pago.',
            ]);
        }

        $pago = $casoDeUso->ejecutar(
            liquidacionId: $liquidacion->id,
            proveedorId: $liquidacion->proveedor_id,
            monto: (float) $datos['monto'],
            encargadoId: (string) $request->user()->id,
            fechaHora: Carbon::parse($datos['fecha_hora'])->setTimezone(config('app.timezone'))->toDateTimeImmutable(),
            metodoPago: $datos['metodo_pago'],
            notas: (string) ($datos['notas'] ?? ''),
            id: $datos['id'],
        );

        return response()->json(['id' => $pago->id, 'liquidacion_id' => $pago->liquidacionId, 'aplicado' => true]);
    }
}
