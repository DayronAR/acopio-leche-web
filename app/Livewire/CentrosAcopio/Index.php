<?php

declare(strict_types=1);

namespace App\Livewire\CentrosAcopio;

use App\Application\CentrosAcopio\CambiarEstadoCentroAcopio;
use App\Application\CentrosAcopio\GuardarCentroAcopio;
use App\Domain\Enums\TipoCentroAcopio;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Listado + modal de crear/editar en la misma pantalla (rediseño a modales, ver conversación,
 * mismo patrón que App\Livewire\Acopiadores\Index). App\Livewire\CentrosAcopio\Formulario ya no
 * existe, se fusionó aquí.
 */
class Index extends Component
{
    public bool $mostrarFormulario = false;

    public ?string $centroId = null;

    public string $nombre = '';

    public string $ubicacion = '';

    public string $capacidadLitrosDia = '';

    public string $capacidadTanqueLitros = '';

    public string $tipoCentro = TipoCentroAcopio::CENTRO_SECTOR->value;

    public bool $activo = true;

    public ?float $latitud = null;

    public ?float $longitud = null;

    public function mount(): void
    {
        if (request()->boolean('crear')) {
            $this->nuevo();

            return;
        }

        $editarId = request()->query('editar');

        if (is_string($editarId)) {
            $this->editar($editarId);
        }
    }

    public function nuevo(): void
    {
        $this->reset([
            'centroId', 'nombre', 'ubicacion', 'capacidadLitrosDia', 'capacidadTanqueLitros',
            'tipoCentro', 'activo', 'latitud', 'longitud',
        ]);
        $this->tipoCentro = TipoCentroAcopio::CENTRO_SECTOR->value;
        $this->activo = true;
        $this->resetErrorBag();
        $this->mostrarFormulario = true;
    }

    public function editar(string $centroId): void
    {
        $modelo = CentroAcopio::findOrFail($centroId);

        $this->resetErrorBag();
        $this->centroId = $modelo->id;
        $this->nombre = $modelo->nombre;
        $this->ubicacion = $modelo->ubicacion;
        $this->capacidadLitrosDia = (string) $modelo->capacidad_litros_dia;
        $this->capacidadTanqueLitros = (string) $modelo->capacidad_tanque_litros;
        $this->tipoCentro = $modelo->tipo_centro->value;
        $this->activo = $modelo->activo;
        $this->latitud = $modelo->latitud;
        $this->longitud = $modelo->longitud;
        $this->mostrarFormulario = true;
    }

    public function cancelarFormulario(): void
    {
        $this->mostrarFormulario = false;
    }

    public function guardar(GuardarCentroAcopio $casoDeUso): void
    {
        $this->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'ubicacion' => ['required', 'string', 'max:150'],
            'capacidadLitrosDia' => ['required', 'numeric', 'min:0'],
            'capacidadTanqueLitros' => ['required', 'numeric', 'min:0'],
            'tipoCentro' => ['required', Rule::enum(TipoCentroAcopio::class)],
            'latitud' => ['nullable', 'numeric', 'between:-90,90'],
            'longitud' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $casoDeUso->ejecutar(
            id: $this->centroId,
            nombre: $this->nombre,
            ubicacion: $this->ubicacion,
            capacidadLitrosDia: (float) $this->capacidadLitrosDia,
            capacidadTanqueLitros: (float) $this->capacidadTanqueLitros,
            tipoCentro: TipoCentroAcopio::from($this->tipoCentro),
            activo: $this->activo,
            latitud: $this->latitud,
            longitud: $this->longitud,
        );

        $this->mostrarFormulario = false;
        session()->flash('mensaje', 'Centro de acopio guardado correctamente.');
    }

    public function cambiarEstado(string $id, bool $activo, CambiarEstadoCentroAcopio $casoDeUso): void
    {
        $casoDeUso->ejecutar($id, $activo);
    }

    public function render()
    {
        return view('livewire.centros-acopio.index', [
            'centros' => CentroAcopio::orderBy('tipo_centro')->orderBy('nombre')->get(),
            'tipos' => TipoCentroAcopio::cases(),
        ])->layout('layouts.app', ['title' => 'Centros de acopio']);
    }
}
