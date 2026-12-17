<?php

declare(strict_types=1);

namespace App\Application\Rutas;

use App\Domain\Enums\EstadoParada;
use App\Domain\Enums\EstadoRuta;
use App\Domain\Exceptions\RegistroNoEncontradoException;
use App\Domain\ParadaRuta;
use App\Domain\Repositories\RutaAcopioRepositorio;
use App\Domain\RutaAcopio;
use Illuminate\Support\Facades\DB;

/**
 * Avance de una ruta reportado desde campo por la app móvil (docs/api-contrato.md, Fase 4): el
 * estado de cada parada y, opcionalmente, el cierre. Idempotente: reenviar el mismo avance no
 * cambia nada (ni siquiera los timestamps, para no provocar bajadas innecesarias).
 *
 * - Una parada nunca retrocede: PENDIENTE no pisa un VISITADO/OMITIDO ya registrado (sería un
 *   reintento atrasado, no una corrección).
 * - El cierre reutiliza CerrarRuta (RF-25, RN-18) y solo se aplica si la ruta sigue EN_CURSO:
 *   una ruta ya FINALIZADA conserva su primer cierre.
 */
final readonly class RegistrarAvanceRuta
{
    public function __construct(
        private RutaAcopioRepositorio $rutas,
        private CerrarRuta $cerrarRuta,
    ) {}

    /** @param array<string, EstadoParada> $estadosPorProveedor proveedorId => estado reportado */
    public function ejecutar(
        string $rutaId,
        array $estadosPorProveedor,
        ?float $volumenDescargadoLitros = null,
        ?\DateTimeImmutable $fechaHoraCierre = null,
    ): ResultadoAvanceRuta {
        return DB::transaction(function () use ($rutaId, $estadosPorProveedor, $volumenDescargadoLitros, $fechaHoraCierre) {
            $ruta = $this->rutas->buscarPorId($rutaId)
                ?? throw new RegistroNoEncontradoException('la ruta', $rutaId);

            $huboCambios = false;
            $proveedoresDeLaRuta = [];
            $paradas = [];

            foreach ($ruta->paradas as $parada) {
                $proveedoresDeLaRuta[$parada->proveedorId] = true;
                $reportado = $estadosPorProveedor[$parada->proveedorId] ?? null;

                if ($reportado === null || $reportado === EstadoParada::PENDIENTE || $reportado === $parada->estadoParada) {
                    $paradas[] = $parada;

                    continue;
                }

                $huboCambios = true;
                $paradas[] = new ParadaRuta(
                    id: $parada->id,
                    rutaAcopioId: $parada->rutaAcopioId,
                    orden: $parada->orden,
                    proveedorId: $parada->proveedorId,
                    estadoParada: $reportado,
                    ubicacionProveedorId: $parada->ubicacionProveedorId,
                );
            }

            if ($huboCambios) {
                $ruta = new RutaAcopio(
                    id: $ruta->id,
                    nombre: $ruta->nombre,
                    acopiadorId: $ruta->acopiadorId,
                    centroSectorId: $ruta->centroSectorId,
                    fecha: $ruta->fecha,
                    paradas: $paradas,
                    estado: $ruta->estado,
                    volumenDescargadoLitros: $ruta->volumenDescargadoLitros,
                    fechaHoraCierre: $ruta->fechaHoraCierre,
                );
                $this->rutas->guardar($ruta);
            }

            if ($volumenDescargadoLitros !== null && $fechaHoraCierre !== null && $ruta->estado === EstadoRuta::EN_CURSO) {
                $ruta = $this->cerrarRuta->ejecutar($rutaId, $volumenDescargadoLitros, $fechaHoraCierre);
            }

            return new ResultadoAvanceRuta(
                ruta: $ruta,
                proveedoresIgnorados: array_values(array_diff(array_keys($estadosPorProveedor), array_keys($proveedoresDeLaRuta))),
            );
        });
    }
}
