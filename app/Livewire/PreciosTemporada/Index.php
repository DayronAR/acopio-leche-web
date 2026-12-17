<?php

declare(strict_types=1);

namespace App\Livewire\PreciosTemporada;

use App\Application\PreciosTemporada\GuardarPrecioTemporada;
use App\Infrastructure\Persistence\Eloquent\PrecioTemporada;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Listado + modal de crear/editar en la misma pantalla (rediseño a modales, ver conversación,
 * mismo patrón que App\Livewire\Acopiadores\Index). App\Livewire\PreciosTemporada\Formulario ya
 * no existe, se fusionó aquí.
 */
class Index extends Component
{
    public bool $mostrarFormulario = false;

    public ?string $precioId = null;

    public string $nombreTemporada = '';

    public string $fechaInicio = '';

    public string $fechaFin = '';

    public string $precioPorLitro = '';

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
        $this->reset(['precioId', 'nombreTemporada', 'fechaInicio', 'fechaFin', 'precioPorLitro']);
        $this->resetErrorBag();
        $this->mostrarFormulario = true;
    }

    public function editar(string $precioId): void
    {
        $modelo = PrecioTemporada::findOrFail($precioId);

        $this->resetErrorBag();
        $this->precioId = $modelo->id;
        $this->nombreTemporada = $modelo->nombre_temporada;
        $this->fechaInicio = $modelo->fecha_inicio->format('Y-m-d');
        $this->fechaFin = $modelo->fecha_fin->format('Y-m-d');
        $this->precioPorLitro = (string) $modelo->precio_por_litro;
        $this->mostrarFormulario = true;
    }

    public function cancelarFormulario(): void
    {
        $this->mostrarFormulario = false;
    }

    public function guardar(GuardarPrecioTemporada $casoDeUso): void
    {
        $this->validate([
            'nombreTemporada' => ['required', 'string', 'max:150'],
            'fechaInicio' => ['required', 'date'],
            'fechaFin' => ['required', 'date', 'after:fechaInicio'],
            'precioPorLitro' => ['required', 'numeric', 'min:0.001'],
        ]);

        $casoDeUso->ejecutar(
            id: $this->precioId,
            nombreTemporada: $this->nombreTemporada,
            fechaInicio: new \DateTimeImmutable($this->fechaInicio),
            fechaFin: new \DateTimeImmutable($this->fechaFin),
            precioPorLitro: (float) $this->precioPorLitro,
            actualizadoPor: Auth::id(),
        );

        $this->mostrarFormulario = false;
        session()->flash('mensaje', 'Precio de temporada guardado correctamente.');
    }

    public function render()
    {
        return view('livewire.precios-temporada.index', [
            'precios' => PrecioTemporada::orderBy('fecha_inicio', 'desc')->get(),
        ])->layout('layouts.app', ['title' => 'Precios de temporada']);
    }
}
