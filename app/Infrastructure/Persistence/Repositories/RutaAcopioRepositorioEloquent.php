<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Enums\EstadoRuta;
use App\Domain\ParadaRuta as ParadaRutaDominio;
use App\Domain\Repositories\RutaAcopioRepositorio;
use App\Domain\RutaAcopio as RutaAcopioDominio;
use App\Domain\ValueObjects\OcupacionProveedorRuta;
use App\Infrastructure\Persistence\Eloquent\ParadaRuta as ParadaRutaEloquent;
use App\Infrastructure\Persistence\Eloquent\RutaAcopio as RutaAcopioEloquent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class RutaAcopioRepositorioEloquent implements RutaAcopioRepositorio
{
    public function guardar(RutaAcopioDominio $ruta): void
    {
        DB::transaction(function () use ($ruta) {
            $modelo = RutaAcopioEloquent::find($ruta->id) ?? new RutaAcopioEloquent;

            $modelo->id = $ruta->id;
            $modelo->nombre = $ruta->nombre;
            $modelo->acopiador_id = $ruta->acopiadorId;
            $modelo->centro_sector_id = $ruta->centroSectorId;
            $modelo->fecha = $ruta->fecha;
            $modelo->estado = $ruta->estado;
            $modelo->volumen_descargado_litros = $ruta->volumenDescargadoLitros;
            $modelo->fecha_hora_cierre = $ruta->fechaHoraCierre;
            $modelo->save();

            // touch() forzado: save() de arriba no actualiza updated_at cuando ningún campo
            // propio de la ruta cambió (Eloquent solo hace UPDATE si hay dirty attributes). Sin
            // esto, una ruta que se queda sin paradas (última parada removida, ver
            // MoverProveedorEntreRutas) sin que cambie ningún campo propio no dejaría rastro de
            // haber cambiado — y la bajada incremental de la app móvil (docs/api-contrato.md)
            // nunca se enteraría. Con esto, cualquier llamada a guardar() siempre bumpea
            // updated_at, se hayan tocado campos propios o no.
            $modelo->touch();

            // Estrategia simple: reemplazar todas las paradas en cada guardado. Razonable
            // mientras la ruta solo se crea/edita antes de iniciar (la Fase 4 agrega el cierre
            // de ruta, que no reordena paradas).
            ParadaRutaEloquent::where('ruta_acopio_id', $ruta->id)->delete();

            foreach ($ruta->paradas as $parada) {
                $paradaModelo = new ParadaRutaEloquent;
                $paradaModelo->id = $parada->id !== '' ? $parada->id : (string) Str::uuid();
                $paradaModelo->ruta_acopio_id = $ruta->id;
                $paradaModelo->orden = $parada->orden;
                $paradaModelo->proveedor_id = $parada->proveedorId;
                $paradaModelo->estado_parada = $parada->estadoParada;
                $paradaModelo->ubicacion_proveedor_id = $parada->ubicacionProveedorId;
                $paradaModelo->save();
            }
        });
    }

    public function buscarPorId(string $id): ?RutaAcopioDominio
    {
        $modelo = RutaAcopioEloquent::with('paradas')->find($id);

        return $modelo === null ? null : $this->aDominio($modelo);
    }

    public function listarTodas(): array
    {
        return RutaAcopioEloquent::with('paradas')
            ->orderBy('fecha', 'desc')
            ->get()
            ->map(fn (RutaAcopioEloquent $m) => $this->aDominio($m))
            ->all();
    }

    public function buscarOcupacionVigente(array $proveedorIds, ?string $excluirRutaId, ?\DateTimeImmutable $fecha = null): array
    {
        if ($proveedorIds === []) {
            return [];
        }

        $paradas = ParadaRutaEloquent::whereIn('proveedor_id', $proveedorIds)
            ->whereHas('ruta', function ($query) use ($excluirRutaId, $fecha) {
                // Por día: solo choca con otra ruta de esa misma fecha (en curso o cerrada). Sin
                // fecha, se mantiene el criterio anterior (cualquier ruta en curso).
                $fecha !== null
                    ? $query->whereDate('fecha', $fecha->format('Y-m-d'))
                    : $query->where('estado', EstadoRuta::EN_CURSO->value);

                if ($excluirRutaId !== null) {
                    $query->where('id', '!=', $excluirRutaId);
                }
            })
            ->with(['ruta.acopiador', 'proveedor'])
            ->get();

        return $paradas->map(fn (ParadaRutaEloquent $p) => new OcupacionProveedorRuta(
            proveedorId: $p->proveedor_id,
            nombreProveedor: $p->proveedor->nombre,
            rutaId: $p->ruta_acopio_id,
            nombreRuta: $p->ruta->nombre,
            nombreAcopiador: $p->ruta->acopiador->nombre,
        ))->all();
    }

    public function buscarAcopiadorIdsConRutaVigente(?string $excluirRutaId, ?\DateTimeImmutable $fecha = null): array
    {
        $query = $fecha !== null
            ? RutaAcopioEloquent::whereDate('fecha', $fecha->format('Y-m-d'))
            : RutaAcopioEloquent::where('estado', EstadoRuta::EN_CURSO->value);

        if ($excluirRutaId !== null) {
            $query->where('id', '!=', $excluirRutaId);
        }

        return $query->pluck('nombre', 'acopiador_id')->all();
    }

    public function listarEnCursoAntesDe(\DateTimeImmutable $hoy): array
    {
        return RutaAcopioEloquent::with('paradas')
            ->where('estado', EstadoRuta::EN_CURSO->value)
            ->whereDate('fecha', '<', $hoy->format('Y-m-d'))
            ->get()
            ->map(fn (RutaAcopioEloquent $m) => $this->aDominio($m))
            ->all();
    }

    private function aDominio(RutaAcopioEloquent $modelo): RutaAcopioDominio
    {
        return new RutaAcopioDominio(
            id: $modelo->id,
            nombre: $modelo->nombre,
            acopiadorId: $modelo->acopiador_id,
            centroSectorId: $modelo->centro_sector_id,
            fecha: $modelo->fecha->toDateTimeImmutable(),
            paradas: $modelo->paradas->map(fn (ParadaRutaEloquent $p) => new ParadaRutaDominio(
                id: $p->id,
                rutaAcopioId: $p->ruta_acopio_id,
                orden: $p->orden,
                proveedorId: $p->proveedor_id,
                estadoParada: $p->estado_parada,
                ubicacionProveedorId: $p->ubicacion_proveedor_id,
            ))->all(),
            estado: $modelo->estado,
            volumenDescargadoLitros: $modelo->volumen_descargado_litros,
            fechaHoraCierre: $modelo->fecha_hora_cierre?->toDateTimeImmutable(),
        );
    }
}
