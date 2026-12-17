<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Clientes\ConsultaDocumentoNoDisponibleException;
use App\Application\Clientes\ConsultarDocumento;
use App\Domain\Enums\TipoDocumentoCliente;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * GET /api/v1/clientes/consulta (docs/api-contrato.md, Fase 8): autocompletar el cliente de una
 * venta desde la app. El token del servicio vive solo en el servidor. Siempre responde 200 con
 * `disponible`/`encontrado`, así la app distingue "no existe" de "no se pudo consultar" y en los
 * dos casos deja escribir a mano.
 */
final class ConsultaDocumentoController extends Controller
{
    public function __invoke(Request $request, ConsultarDocumento $consultar): JsonResponse
    {
        $datos = $request->validate([
            'tipo' => ['required', Rule::enum(TipoDocumentoCliente::class)],
            'numero' => ['required', 'string', 'max:20'],
        ]);

        try {
            $resultado = $consultar->ejecutar(TipoDocumentoCliente::from($datos['tipo']), trim($datos['numero']));
        } catch (ConsultaDocumentoNoDisponibleException $e) {
            return response()->json(['disponible' => false, 'encontrado' => false, 'mensaje' => $e->getMessage()]);
        }

        if ($resultado === null) {
            return response()->json(['disponible' => true, 'encontrado' => false, 'mensaje' => 'No se encontró ese documento.']);
        }

        return response()->json([
            'disponible' => true,
            'encontrado' => true,
            'nombre' => $resultado->nombre,
            'direccion' => $resultado->direccion,
            'advertencia' => $resultado->advertencia(),
            'agente_retencion' => $resultado->esAgenteRetencion,
        ]);
    }
}
