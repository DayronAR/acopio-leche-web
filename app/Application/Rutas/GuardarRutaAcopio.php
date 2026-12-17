<?php

declare(strict_types=1);

namespace App\Application\Rutas;

use App\Domain\Enums\EstadoParada;
use App\Domain\Exceptions\AcopiadorNoSePuedeCambiarEnRutaIniciadaException;
use App\Domain\Exceptions\AcopiadorYaEnOtraRutaVigenteException;
use App\Domain\Exceptions\ProveedorDuplicadoEnRutaException;
use App\Domain\Exceptions\ProveedorSinUbicacionActivaException;
use App\Domain\Exceptions\ProveedorYaEnOtraRutaVigenteException;
use App\Domain\Exceptions\RegistroNoEncontradoException;
use App\Domain\Exceptions\UbicacionNoPerteneceAlProveedorException;
use App\Domain\ParadaRuta;
use App\Domain\Repositories\ProveedorRepositorio;
use App\Domain\Repositories\RutaAcopioRepositorio;
use App\Domain\Repositories\UbicacionProveedorRepositorio;
use App\Domain\RutaAcopio;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Antes de guardar, valida exclusividad de proveedores Y de acopiador:
 * - un mismo proveedor no puede repetirse dentro de la misma ruta (ProveedorDuplicadoEnRutaException);
 * - un proveedor activo no puede estar en OTRA ruta EN_CURSO, sin importar fecha ni acopiador —
 *   regla GLOBAL confirmada por el usuario (ProveedorYaEnOtraRutaVigenteException, con el
 *   detalle de qué ruta y qué acopiador ya lo tienen). Reemplaza la variante de la Fase 1 que
 *   solo bloqueaba dentro de la MISMA FECHA: permitía el mismo proveedor en rutas de fechas
 *   distintas al mismo tiempo, lo cual era el bug reportado. La única forma de cambiar a un
 *   proveedor de ruta es MoverProveedorEntreRutas.
 * - además, un proveedor va en una sola ruta POR DÍA, aunque la otra ruta de esa fecha ya esté
 *   FINALIZADA (regla confirmada por el usuario: si no, otro acopiador lo ve como "ya entregado");
 * - si la ruta ya tiene paradas visitadas u omitidas, no se le puede cambiar el acopiador
 *   (AcopiadorNoSePuedeCambiarEnRutaIniciadaException): lo recogido es del acopiador original,
 *   para los proveedores que faltan se crea otra ruta. Las paradas que siguen en la ruta
 *   conservan su estado al editar.
 * - un acopiador solo puede tener UNA ruta EN_CURSO a la vez (AcopiadorYaEnOtraRutaVigenteException)
 *   — al cerrarla (FINALIZADA) queda libre para una ruta nueva, mismo criterio que la
 *   exclusividad de proveedores. También reforzado a nivel de base de datos (índice único
 *   condicional sobre acopiador_id cuando estado = EN_CURSO, ver migración
 *   add_acopiador_vigente_unico_a_rutas_acopio_table) como última línea de defensa ante
 *   cualquier otro punto de entrada que no pase por este caso de uso.
 *
 * Protección ante concurrencia: antes de consultar la ocupación, se bloquean (`lockForUpdate`)
 * las filas de `proveedores` y la del `acopiador` involucrados — así dos administradores
 * guardando rutas distintas con el mismo proveedor/acopiador al mismo tiempo se serializan (el
 * segundo espera, relee, y encuentra la ocupación que el primero acaba de crear) en vez de que
 * ambos pasen la validación en paralelo.
 *
 * EXTENSIÓN PROPUESTA (Fase 3): cada parada indica opcionalmente CUÁL ubicación del proveedor
 * usar (`ubicacionProveedorId`); si no se indica, se usa la ACTUAL del proveedor en ese momento.
 * Un proveedor sin ninguna ubicación activa no se puede agregar a una ruta
 * (ProveedorSinUbicacionActivaException); una ubicación indicada explícitamente que no le
 * pertenece o no está activa se rechaza (UbicacionNoPerteneceAlProveedorException). La
 * exclusividad sigue siendo por PROVEEDOR, no por ubicación.
 */
final readonly class GuardarRutaAcopio
{
    public function __construct(
        private RutaAcopioRepositorio $rutas,
        private ProveedorRepositorio $proveedores,
        private UbicacionProveedorRepositorio $ubicaciones,
    ) {}

    /** @param list<array{proveedorId: string, ubicacionProveedorId: ?string}> $paradasEnOrden */
    public function ejecutar(
        ?string $id,
        string $nombre,
        string $acopiadorId,
        string $centroSectorId,
        \DateTimeImmutable $fecha,
        array $paradasEnOrden,
    ): RutaAcopio {
        $rutaId = $id ?? (string) Str::uuid();

        return DB::transaction(function () use ($rutaId, $nombre, $acopiadorId, $centroSectorId, $fecha, $paradasEnOrden) {
            DB::table('acopiadores')->where('id', $acopiadorId)->lockForUpdate()->get();

            $existente = $this->rutas->buscarPorId($rutaId);
            $estadoAnteriorPorProveedor = [];
            foreach ($existente?->paradas ?? [] as $parada) {
                $estadoAnteriorPorProveedor[$parada->proveedorId] = $parada->estadoParada;
            }
            $yaIniciada = array_filter($estadoAnteriorPorProveedor, fn (EstadoParada $e) => $e !== EstadoParada::PENDIENTE) !== [];

            if ($existente !== null && $yaIniciada && $existente->acopiadorId !== $acopiadorId) {
                throw new AcopiadorNoSePuedeCambiarEnRutaIniciadaException($existente->nombre);
            }

            $acopiadoresOcupados = $this->rutas->buscarAcopiadorIdsConRutaVigente(excluirRutaId: $rutaId, fecha: $fecha);

            if (isset($acopiadoresOcupados[$acopiadorId])) {
                throw new AcopiadorYaEnOtraRutaVigenteException($acopiadoresOcupados[$acopiadorId]);
            }

            $proveedorIdsEnOrden = array_map(fn (array $p) => $p['proveedorId'], $paradasEnOrden);

            if ($proveedorIdsEnOrden !== []) {
                DB::table('proveedores')->whereIn('id', $proveedorIdsEnOrden)->lockForUpdate()->get();
            }

            $vistos = [];
            foreach ($proveedorIdsEnOrden as $proveedorId) {
                if (isset($vistos[$proveedorId])) {
                    $proveedor = $this->proveedores->buscarPorId($proveedorId)
                        ?? throw new RegistroNoEncontradoException('el proveedor', $proveedorId);

                    throw new ProveedorDuplicadoEnRutaException($proveedor->nombre);
                }
                $vistos[$proveedorId] = true;
            }

            $ocupaciones = $this->rutas->buscarOcupacionVigente($proveedorIdsEnOrden, excluirRutaId: $rutaId, fecha: $fecha);

            if ($ocupaciones !== []) {
                throw new ProveedorYaEnOtraRutaVigenteException($ocupaciones);
            }

            $paradas = [];
            foreach (array_values($paradasEnOrden) as $indice => $entrada) {
                $proveedorId = $entrada['proveedorId'];
                $ubicacionProveedorId = $entrada['ubicacionProveedorId'] ?? null;

                if ($ubicacionProveedorId !== null) {
                    $ubicacion = $this->ubicaciones->buscarPorId($ubicacionProveedorId);
                    if ($ubicacion === null || $ubicacion->proveedorId !== $proveedorId || ! $ubicacion->activa) {
                        throw new UbicacionNoPerteneceAlProveedorException;
                    }
                } else {
                    $actual = $this->ubicaciones->buscarActualDeProveedor($proveedorId);
                    if ($actual === null) {
                        $proveedor = $this->proveedores->buscarPorId($proveedorId)
                            ?? throw new RegistroNoEncontradoException('el proveedor', $proveedorId);

                        throw new ProveedorSinUbicacionActivaException($proveedor->nombre);
                    }
                    $ubicacionProveedorId = $actual->id;
                }

                $paradas[] = new ParadaRuta(
                    id: (string) Str::uuid(),
                    rutaAcopioId: $rutaId,
                    orden: $indice + 1,
                    proveedorId: $proveedorId,
                    estadoParada: $estadoAnteriorPorProveedor[$proveedorId] ?? EstadoParada::PENDIENTE,
                    ubicacionProveedorId: $ubicacionProveedorId,
                );
            }

            $ruta = new RutaAcopio(
                id: $rutaId,
                nombre: $nombre,
                acopiadorId: $acopiadorId,
                centroSectorId: $centroSectorId,
                fecha: $fecha,
                paradas: $paradas,
            );

            $this->rutas->guardar($ruta);

            return $ruta;
        });
    }
}
