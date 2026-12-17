<?php

declare(strict_types=1);

namespace App\Livewire\Acopiadores;

use App\Application\Acopiadores\EliminarAcopiador;
use App\Application\Acopiadores\GuardarAcopiador;
use App\Domain\Exceptions\AcopiadorConHistorialException;
use App\Domain\ValueObjects\Sector;
use App\Domain\ValueObjects\Vehiculo;
use App\Infrastructure\Persistence\Eloquent\Acopiador;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Listado + modal de crear/editar en la misma pantalla (rediseño a modales, ver conversación).
 * Antes "Nuevo"/"Editar" navegaban a App\Livewire\Acopiadores\Formulario (ruta aparte); ese
 * componente ya no existe, se fusionó aquí. Las rutas /acopiadores/crear y
 * /acopiadores/{id}/editar siguen existiendo (routes/web.php) pero ahora solo redirigen acá
 * con un parámetro que reabre el modal, para no romper enlaces ya guardados.
 */
class Index extends Component
{
    public bool $mostrarFormulario = false;

    public ?string $acopiadorId = null;

    public string $nombre = '';

    public ?string $centroAcopioId = null;

    public string $vehiculo = '';

    /** @var array<int, string> */
    public array $sectoresAsignados = [];

    public ?float $puntoPartidaLatitud = null;

    public ?float $puntoPartidaLongitud = null;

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
            'acopiadorId', 'nombre', 'centroAcopioId', 'vehiculo',
            'sectoresAsignados', 'puntoPartidaLatitud', 'puntoPartidaLongitud',
        ]);
        $this->resetErrorBag();
        $this->mostrarFormulario = true;
    }

    public function editar(string $acopiadorId): void
    {
        $modelo = Acopiador::findOrFail($acopiadorId);

        $this->resetErrorBag();
        $this->acopiadorId = $modelo->id;
        $this->nombre = $modelo->nombre;
        $this->centroAcopioId = $modelo->centro_acopio_id;
        $this->vehiculo = $modelo->vehiculo;
        $this->sectoresAsignados = $modelo->sectores_asignados ?? [];
        $this->puntoPartidaLatitud = $modelo->punto_partida_latitud;
        $this->puntoPartidaLongitud = $modelo->punto_partida_longitud;
        $this->mostrarFormulario = true;
    }

    public function cancelarFormulario(): void
    {
        $this->mostrarFormulario = false;
    }

    public function guardar(GuardarAcopiador $casoDeUso): void
    {
        $this->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'centroAcopioId' => ['required', 'uuid'],
            'vehiculo' => ['required', Rule::in(Vehiculo::TODOS)],
            'sectoresAsignados' => ['required', 'array', 'min:1'],
            'sectoresAsignados.*' => [Rule::in(Sector::TODOS)],
            'puntoPartidaLatitud' => ['nullable', 'numeric', 'between:-90,90'],
            'puntoPartidaLongitud' => ['nullable', 'numeric', 'between:-180,180'],
        ], [
            'centroAcopioId.required' => 'Selecciona el centro de acopio al que reporta.',
            'sectoresAsignados.required' => 'Selecciona al menos un sector.',
        ]);

        $casoDeUso->ejecutar(
            id: $this->acopiadorId,
            nombre: $this->nombre,
            centroAcopioId: (string) $this->centroAcopioId,
            vehiculo: $this->vehiculo,
            sectoresAsignados: $this->sectoresAsignados,
            puntoPartidaLatitud: $this->puntoPartidaLatitud,
            puntoPartidaLongitud: $this->puntoPartidaLongitud,
        );

        $this->mostrarFormulario = false;
        session()->flash('mensaje', 'Acopiador guardado correctamente.');
    }

    public function eliminar(string $acopiadorId, EliminarAcopiador $casoDeUso): void
    {
        try {
            $casoDeUso->ejecutar($acopiadorId);
            session()->flash('mensaje', 'Acopiador eliminado junto con su cuenta.');
        } catch (AcopiadorConHistorialException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.acopiadores.index', [
            'acopiadores' => Acopiador::with('centroAcopio')->orderBy('nombre')->get(),
            'centros' => CentroAcopio::orderBy('nombre')->get(),
            'vehiculos' => Vehiculo::TODOS,
            'sectores' => Sector::TODOS,
        ])->layout('layouts.app', ['title' => 'Acopiadores']);
    }
}
