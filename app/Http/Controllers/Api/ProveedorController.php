<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Application\Proveedores\GuardarProveedor;
use App\Domain\Enums\CalificacionProveedor;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\GuardarProveedorApiRequest;
use App\Http\Resources\ProveedorResource;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Endpoint REST de sincronización para la app móvil (Compose Multiplatform / Ktor). Exige token
 * de Sanctum y rol ADMINISTRADOR (ver routes/api.php) — un token de otro rol no debe poder ver
 * ni tocar el padrón completo de proveedores sin el aislamiento por acopiador que sí aplica
 * /api/v1/sync/bajada. Lee el modelo Eloquent directamente (igual que Livewire\Proveedores\Index),
 * porque el índice y el estado de borrado/actualización son detalles de sincronización, no de
 * negocio; las escrituras de negocio (alta/edición) sí pasan por el caso de uso GuardarProveedor.
 */
final class ProveedorController extends Controller
{
    public function __construct(
        private readonly GuardarProveedor $guardarProveedor,
    ) {}

    public function index(): JsonResponse
    {
        $proveedores = Proveedor::withTrashed()
            ->orderBy('nombre')
            ->get();

        return ProveedorResource::collection($proveedores)->response();
    }

    public function store(GuardarProveedorApiRequest $request): JsonResponse
    {
        $datos = $request->validated();

        // Si el cliente mandó id (siempre lo manda: ver GuardarProveedorApiRequest), se
        // conserva — así el registro creado offline nunca cambia de id al sincronizar.
        $proveedor = $this->guardarProveedor->ejecutar(
            id: $datos['id'] ?? null,
            nombre: $datos['nombre'],
            documento: $datos['documento'],
            telefono: $datos['telefono'],
            sector: $datos['sector'],
            entregaDirectaEnPlanta: $datos['entrega_directa_en_planta'],
            numeroVacas: $datos['numero_vacas'],
            calificacion: CalificacionProveedor::from($datos['calificacion']),
            activo: $datos['activo'],
            exigirUbicacion: false,
        );

        $modelo = Proveedor::findOrFail($proveedor->id);

        return (new ProveedorResource($modelo))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(GuardarProveedorApiRequest $request, string $id): JsonResponse
    {
        // Sin withTrashed a propósito: GuardarProveedor::ejecutar()->guardar() busca el
        // registro con Proveedor::find() (sin trashed); permitir editar uno ya eliminado
        // insertaría una fila duplicada con el mismo id en vez de actualizarla.
        Proveedor::findOrFail($id);

        $datos = $request->validated();

        $this->guardarProveedor->ejecutar(
            id: $id,
            nombre: $datos['nombre'],
            documento: $datos['documento'],
            telefono: $datos['telefono'],
            sector: $datos['sector'],
            entregaDirectaEnPlanta: $datos['entrega_directa_en_planta'],
            numeroVacas: $datos['numero_vacas'],
            calificacion: CalificacionProveedor::from($datos['calificacion']),
            activo: $datos['activo'],
            exigirUbicacion: false,
        );

        $modelo = Proveedor::findOrFail($id);

        return (new ProveedorResource($modelo))->response();
    }

    public function destroy(string $id): JsonResponse
    {
        $modelo = Proveedor::withTrashed()->findOrFail($id);

        if (! $modelo->trashed()) {
            $modelo->delete();
        }

        return (new ProveedorResource($modelo))->response();
    }
}
