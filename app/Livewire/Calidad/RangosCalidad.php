<?php

declare(strict_types=1);

namespace App\Livewire\Calidad;

use App\Application\Calidad\ActualizarRangosCalidad;
use App\Domain\Enums\ParametroCalidad;
use App\Domain\Repositories\RangoCalidadRepositorio;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class RangosCalidad extends Component
{
    /** @var array<string, array{id: ?string, rangoMin: string, rangoMax: string}> */
    public array $filas = [];

    public function mount(RangoCalidadRepositorio $rangos): void
    {
        $existentes = collect($rangos->listarTodos())->keyBy(fn ($r) => $r->parametro->value);

        foreach (ParametroCalidad::cases() as $parametro) {
            $existente = $existentes->get($parametro->value);

            $this->filas[$parametro->value] = [
                'id' => $existente?->id,
                'rangoMin' => $existente !== null ? (string) $existente->rangoMin : '',
                'rangoMax' => $existente !== null ? (string) $existente->rangoMax : '',
            ];
        }
    }

    public function guardar(ActualizarRangosCalidad $casoDeUso): void
    {
        $reglas = [];
        foreach (ParametroCalidad::cases() as $parametro) {
            $reglas["filas.{$parametro->value}.rangoMin"] = ['required', 'numeric'];
            $reglas["filas.{$parametro->value}.rangoMax"] = ['required', 'numeric', 'gte:filas.'.$parametro->value.'.rangoMin'];
        }

        $this->validate($reglas, [
            'gte' => 'El máximo debe ser mayor o igual que el mínimo.',
        ]);

        $filas = [];
        foreach ($this->filas as $parametroValor => $fila) {
            $filas[] = [
                'id' => $fila['id'],
                'parametro' => ParametroCalidad::from($parametroValor),
                'rangoMin' => (float) $fila['rangoMin'],
                'rangoMax' => (float) $fila['rangoMax'],
            ];
        }

        $casoDeUso->ejecutar($filas, Auth::id());

        session()->flash('mensaje', 'Rangos de calidad actualizados correctamente.');
    }

    public function render()
    {
        return view('livewire.calidad.rangos-calidad', [
            'parametros' => ParametroCalidad::cases(),
        ])->layout('layouts.app', ['title' => 'Rangos de calidad']);
    }
}
