<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\ConsumoInsumoProduccion as ConsumoInsumoProduccionDominio;
use App\Domain\DetalleProduccionDerivado as DetalleProduccionDerivadoDominio;
use App\Domain\ProduccionDerivado as ProduccionDerivadoDominio;
use App\Domain\Repositories\ProduccionDerivadoRepositorio;
use App\Infrastructure\Persistence\Eloquent\ConsumoInsumoProduccion as ConsumoInsumoProduccionEloquent;
use App\Infrastructure\Persistence\Eloquent\DetalleProduccionDerivado as DetalleProduccionDerivadoEloquent;
use App\Infrastructure\Persistence\Eloquent\ProduccionDerivado as ProduccionDerivadoEloquent;
use Illuminate\Support\Facades\DB;

final class ProduccionDerivadoRepositorioEloquent implements ProduccionDerivadoRepositorio
{
    public function guardar(ProduccionDerivadoDominio $produccion): void
    {
        DB::transaction(function () use ($produccion) {
            $modelo = ProduccionDerivadoEloquent::find($produccion->id) ?? new ProduccionDerivadoEloquent;

            $modelo->id = $produccion->id;
            $modelo->codigo_lote = $produccion->codigoLote;
            $modelo->fecha_produccion = $produccion->fechaProduccion;
            $modelo->responsable_id = $produccion->responsableId;
            $modelo->observaciones = $produccion->observaciones;
            $modelo->save();

            // Igual que con la cabecera antes de esta extensión: los consumos de una línea se
            // escriben UNA sola vez, al crearla — son un hecho histórico congelado (costo al
            // momento), no una lista editable. Un guardado posterior de una línea EXISTENTE (p.
            // ej. AnularProduccionDerivado marcando esa línea $anulada) nunca debe tocarlos ni
            // volver a insertarlos.
            foreach ($produccion->detalle as $linea) {
                $lineaModelo = DetalleProduccionDerivadoEloquent::find($linea->id);
                $esNuevaLinea = $lineaModelo === null;
                $lineaModelo ??= new DetalleProduccionDerivadoEloquent;

                $lineaModelo->id = $linea->id;
                $lineaModelo->produccion_derivado_id = $produccion->id;
                $lineaModelo->receta_id = $linea->recetaId;
                $lineaModelo->cantidad_unidades_producidas = $linea->cantidadUnidadesProducidas;
                $lineaModelo->costo_total = $linea->costoTotal;
                $lineaModelo->anulada = $linea->anulada;
                $lineaModelo->save();

                if ($esNuevaLinea) {
                    foreach ($linea->consumos as $consumo) {
                        $consumoModelo = new ConsumoInsumoProduccionEloquent;
                        $consumoModelo->id = $consumo->id;
                        $consumoModelo->detalle_produccion_derivado_id = $linea->id;
                        $consumoModelo->insumo_id = $consumo->insumoId;
                        $consumoModelo->cantidad_consumida = $consumo->cantidadConsumida;
                        $consumoModelo->costo_unitario_al_momento = $consumo->costoUnitarioAlMomento;
                        $consumoModelo->save();
                    }
                }
            }
        });
    }

    public function buscarPorId(string $id): ?ProduccionDerivadoDominio
    {
        $modelo = ProduccionDerivadoEloquent::with('detalle.consumos')->find($id);

        return $modelo === null ? null : $this->aDominio($modelo);
    }

    public function listarTodas(): array
    {
        return ProduccionDerivadoEloquent::with(['detalle.consumos'])
            ->orderByDesc('fecha_produccion')
            ->get()
            ->map(fn (ProduccionDerivadoEloquent $m) => $this->aDominio($m))
            ->all();
    }

    private function aDominio(ProduccionDerivadoEloquent $modelo): ProduccionDerivadoDominio
    {
        return new ProduccionDerivadoDominio(
            id: $modelo->id,
            codigoLote: $modelo->codigo_lote,
            fechaProduccion: $modelo->fecha_produccion->toDateTimeImmutable(),
            responsableId: $modelo->responsable_id,
            observaciones: $modelo->observaciones,
            detalle: $modelo->detalle->map(fn (DetalleProduccionDerivadoEloquent $d) => new DetalleProduccionDerivadoDominio(
                id: $d->id,
                recetaId: $d->receta_id,
                cantidadUnidadesProducidas: $d->cantidad_unidades_producidas,
                costoTotal: $d->costo_total,
                consumos: $d->consumos->map(fn (ConsumoInsumoProduccionEloquent $c) => new ConsumoInsumoProduccionDominio(
                    id: $c->id,
                    insumoId: $c->insumo_id,
                    cantidadConsumida: $c->cantidad_consumida,
                    costoUnitarioAlMomento: $c->costo_unitario_al_momento,
                ))->all(),
                anulada: $d->anulada,
            ))->all(),
        );
    }

    public function listarLineasVigentesDeReceta(string $recetaId): array
    {
        return DetalleProduccionDerivadoEloquent::with('produccion')
            ->where('receta_id', $recetaId)
            ->where('anulada', false)
            ->get()
            ->map(fn (DetalleProduccionDerivadoEloquent $l) => [
                'produccionId' => $l->produccion_derivado_id,
                'cantidad' => (int) $l->cantidad_unidades_producidas,
                'fecha' => $l->produccion->fecha_produccion->toDateTimeImmutable(),
            ])
            ->values()
            ->all();
    }
}
