<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\IngredienteReceta as IngredienteRecetaDominio;
use App\Domain\Receta as RecetaDominio;
use App\Domain\Repositories\RecetaRepositorio;
use App\Infrastructure\Persistence\Eloquent\IngredienteReceta as IngredienteRecetaEloquent;
use App\Infrastructure\Persistence\Eloquent\Receta as RecetaEloquent;
use Illuminate\Support\Facades\DB;

final class RecetaRepositorioEloquent implements RecetaRepositorio
{
    public function guardar(RecetaDominio $receta): void
    {
        DB::transaction(function () use ($receta) {
            $modelo = RecetaEloquent::find($receta->id) ?? new RecetaEloquent;

            $modelo->id = $receta->id;
            $modelo->nombre_producto = $receta->nombreProducto;
            $modelo->categoria = $receta->categoria;
            $modelo->tiempo_preparacion_minutos = $receta->tiempoPreparacionMinutos;
            $modelo->tiempo_proceso_minutos = $receta->tiempoProcesoMinutos;
            $modelo->temperatura_conservacion = $receta->temperaturaConservacion;
            $modelo->activa = $receta->activa;
            $modelo->es_demostracion = $receta->esDemostracion;
            $modelo->save();

            // Estrategia simple: reemplazar todos los ingredientes en cada guardado, igual que
            // RutaAcopio con sus paradas — no hay pantalla que edite un ingrediente suelto.
            IngredienteRecetaEloquent::where('receta_id', $receta->id)->delete();

            foreach ($receta->ingredientes as $ingrediente) {
                $ingredienteModelo = new IngredienteRecetaEloquent;
                $ingredienteModelo->id = $ingrediente->id;
                $ingredienteModelo->receta_id = $receta->id;
                $ingredienteModelo->insumo_id = $ingrediente->insumoId;
                $ingredienteModelo->cantidad = $ingrediente->cantidad;
                $ingredienteModelo->save();
            }
        });
    }

    public function buscarPorId(string $id): ?RecetaDominio
    {
        $modelo = RecetaEloquent::with('ingredientes')->find($id);

        return $modelo === null ? null : $this->aDominio($modelo);
    }

    public function listarTodas(): array
    {
        return RecetaEloquent::with('ingredientes')
            ->orderBy('nombre_producto')
            ->get()
            ->map(fn (RecetaEloquent $m) => $this->aDominio($m))
            ->all();
    }

    public function listarActivasQueUsanInsumo(string $insumoId): array
    {
        return RecetaEloquent::with('ingredientes')
            ->where('activa', true)
            ->whereHas('ingredientes', fn ($q) => $q->where('insumo_id', $insumoId))
            ->orderBy('nombre_producto')
            ->get()
            ->map(fn (RecetaEloquent $m) => $this->aDominio($m))
            ->all();
    }

    private function aDominio(RecetaEloquent $modelo): RecetaDominio
    {
        return new RecetaDominio(
            id: $modelo->id,
            nombreProducto: $modelo->nombre_producto,
            categoria: $modelo->categoria,
            tiempoPreparacionMinutos: $modelo->tiempo_preparacion_minutos,
            tiempoProcesoMinutos: $modelo->tiempo_proceso_minutos,
            temperaturaConservacion: $modelo->temperatura_conservacion,
            ingredientes: $modelo->ingredientes->map(fn (IngredienteRecetaEloquent $i) => new IngredienteRecetaDominio(
                id: $i->id,
                insumoId: $i->insumo_id,
                cantidad: $i->cantidad,
            ))->all(),
            activa: $modelo->activa,
            esDemostracion: $modelo->es_demostracion,
        );
    }
}
