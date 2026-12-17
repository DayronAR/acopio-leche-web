<?php

declare(strict_types=1);

namespace App\Application\Rutas;

use App\Domain\Exceptions\ProveedorNoEstaEnLaRutaException;
use App\Domain\Exceptions\RegistroNoEncontradoException;
use App\Domain\ParadaRuta;
use App\Domain\Repositories\ProveedorRepositorio;
use App\Domain\Repositories\RutaAcopioRepositorio;
use Illuminate\Support\Facades\DB;

/**
 * EXTENSIÓN PROPUESTA (Fase 1, pendiente de validar con el interesado): quita un proveedor de la
 * ruta origen y lo agrega al final de la ruta destino, en una sola transacción — el historial de
 * Entrega no se toca (Entrega no referencia rutas ni paradas, verificado en la Fase 0).
 *
 * Reutiliza GuardarRutaAcopio dos veces (origen sin el proveedor, luego destino con el proveedor)
 * en vez de reimplementar el reemplazo de paradas: así la exclusividad de la Fase 1 también se
 * aplica al destino sin duplicar la validación. El guardado de origen ocurre primero, DENTRO de
 * la misma transacción, así que cuando se valida el destino, la baja del proveedor en origen ya
 * es visible para esa misma conexión — nunca se ve a sí mismo como "ocupado".
 *
 * EXTENSIÓN PROPUESTA (Fase 3): la parada movida conserva la MISMA ubicacionProveedorId que
 * tenía en la ruta de origen (no se recalcula a la actual del proveedor) — mover una parada de
 * ruta no debe cambiar silenciosamente a qué ubicación va el acopiador.
 */
final readonly class MoverProveedorEntreRutas
{
    public function __construct(
        private RutaAcopioRepositorio $rutas,
        private ProveedorRepositorio $proveedores,
        private GuardarRutaAcopio $guardarRuta,
    ) {}

    public function ejecutar(string $proveedorId, string $rutaOrigenId, string $rutaDestinoId): void
    {
        DB::transaction(function () use ($proveedorId, $rutaOrigenId, $rutaDestinoId) {
            $origen = $this->rutas->buscarPorId($rutaOrigenId)
                ?? throw new RegistroNoEncontradoException('la ruta de origen', $rutaOrigenId);

            $destino = $this->rutas->buscarPorId($rutaDestinoId)
                ?? throw new RegistroNoEncontradoException('la ruta de destino', $rutaDestinoId);

            $proveedorIdsOrigen = array_map(fn (ParadaRuta $p) => $p->proveedorId, $origen->paradas);

            if (! in_array($proveedorId, $proveedorIdsOrigen, true)) {
                $proveedor = $this->proveedores->buscarPorId($proveedorId)
                    ?? throw new RegistroNoEncontradoException('el proveedor', $proveedorId);

                throw new ProveedorNoEstaEnLaRutaException($proveedor->nombre, $origen->nombre);
            }

            $paradaMovida = null;
            foreach ($origen->paradas as $parada) {
                if ($parada->proveedorId === $proveedorId) {
                    $paradaMovida = $parada;
                    break;
                }
            }

            $paradasOrigen = array_values(array_filter(
                array_map(fn (ParadaRuta $p) => ['proveedorId' => $p->proveedorId, 'ubicacionProveedorId' => $p->ubicacionProveedorId], $origen->paradas),
                fn (array $p) => $p['proveedorId'] !== $proveedorId,
            ));

            $this->guardarRuta->ejecutar(
                id: $origen->id,
                nombre: $origen->nombre,
                acopiadorId: $origen->acopiadorId,
                centroSectorId: $origen->centroSectorId,
                fecha: $origen->fecha,
                paradasEnOrden: $paradasOrigen,
            );

            $paradasDestino = array_map(fn (ParadaRuta $p) => ['proveedorId' => $p->proveedorId, 'ubicacionProveedorId' => $p->ubicacionProveedorId], $destino->paradas);
            $paradasDestino[] = ['proveedorId' => $proveedorId, 'ubicacionProveedorId' => $paradaMovida->ubicacionProveedorId];

            $this->guardarRuta->ejecutar(
                id: $destino->id,
                nombre: $destino->nombre,
                acopiadorId: $destino->acopiadorId,
                centroSectorId: $destino->centroSectorId,
                fecha: $destino->fecha,
                paradasEnOrden: $paradasDestino,
            );
        });
    }
}
