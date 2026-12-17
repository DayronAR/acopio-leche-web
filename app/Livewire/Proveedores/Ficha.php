<?php

declare(strict_types=1);

namespace App\Livewire\Proveedores;

use App\Application\Proveedores\CambiarEstadoProveedor;
use App\Application\Proveedores\DarDeBajaUbicacionProveedor;
use App\Application\Proveedores\GuardarUbicacionProveedor;
use App\Domain\Exceptions\DebeElegirNuevaUbicacionActualException;
use App\Domain\Exceptions\UbicacionNoPerteneceAlProveedorException;
use App\Domain\Exceptions\UltimaUbicacionActivaException;
use App\Infrastructure\Persistence\Eloquent\AnalisisCalidad;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use App\Infrastructure\Persistence\Eloquent\UbicacionProveedor;
use Livewire\Component;

class Ficha extends Component
{
    public string $proveedorId;

    public bool $agregandoUbicacion = false;

    public string $nombreNuevaUbicacion = '';

    public ?float $latitudNueva = null;

    public ?float $longitudNueva = null;

    public string $referenciaNueva = '';

    public bool $marcarComoActualNueva = false;

    public ?string $ubicacionParaDarDeBajaId = null;

    public string $nuevaActualParaBajaId = '';

    public function mount(string $proveedor): void
    {
        $this->proveedorId = $proveedor;
    }

    public function cambiarEstado(bool $activo, CambiarEstadoProveedor $casoDeUso): void
    {
        $casoDeUso->ejecutar($this->proveedorId, $activo);
    }

    public function abrirFormularioUbicacion(): void
    {
        $this->agregandoUbicacion = true;
        $this->reset(['nombreNuevaUbicacion', 'latitudNueva', 'longitudNueva', 'referenciaNueva', 'marcarComoActualNueva']);
        $this->resetErrorBag();
    }

    public function cancelarUbicacion(): void
    {
        $this->agregandoUbicacion = false;
    }

    public function guardarUbicacion(GuardarUbicacionProveedor $casoDeUso): void
    {
        $this->validate([
            'nombreNuevaUbicacion' => ['required', 'string', 'max:150'],
            'latitudNueva' => ['required', 'numeric', 'between:-90,90'],
            'longitudNueva' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $casoDeUso->ejecutar(
            id: null,
            proveedorId: $this->proveedorId,
            nombre: $this->nombreNuevaUbicacion,
            latitud: $this->latitudNueva,
            longitud: $this->longitudNueva,
            referencia: $this->referenciaNueva !== '' ? $this->referenciaNueva : null,
            marcarComoActual: $this->marcarComoActualNueva,
        );

        $this->agregandoUbicacion = false;
        session()->flash('mensaje', 'Ubicación agregada correctamente.');
    }

    public function marcarComoActual(string $ubicacionId, GuardarUbicacionProveedor $casoDeUso): void
    {
        $casoDeUso->marcarComoActual($ubicacionId);
        session()->flash('mensaje', 'Ubicación marcada como actual.');
    }

    public function abrirModalBaja(string $ubicacionId): void
    {
        $this->ubicacionParaDarDeBajaId = $ubicacionId;
        $this->nuevaActualParaBajaId = '';
        $this->resetErrorBag();
    }

    public function cancelarBaja(): void
    {
        $this->reset(['ubicacionParaDarDeBajaId', 'nuevaActualParaBajaId']);
    }

    public function confirmarBaja(DarDeBajaUbicacionProveedor $casoDeUso): void
    {
        try {
            $casoDeUso->ejecutar(
                ubicacionId: $this->ubicacionParaDarDeBajaId,
                nuevaActualId: $this->nuevaActualParaBajaId !== '' ? $this->nuevaActualParaBajaId : null,
            );
        } catch (UltimaUbicacionActivaException|DebeElegirNuevaUbicacionActualException|UbicacionNoPerteneceAlProveedorException $e) {
            $this->addError('nuevaActualParaBajaId', $e->getMessage());

            return;
        }

        $this->reset(['ubicacionParaDarDeBajaId', 'nuevaActualParaBajaId']);
        session()->flash('mensaje', 'Ubicación dada de baja correctamente.');
    }

    public function render()
    {
        $proveedor = Proveedor::with([
            'entregas' => fn ($q) => $q->latest('fecha')->limit(10),
            'entregas.centroAcopio',
            'pagos' => fn ($q) => $q->latest('fecha_hora')->limit(10),
        ])->findOrFail($this->proveedorId);

        $analisisNormales = AnalisisCalidad::whereHas('entrega', fn ($q) => $q->where('proveedor_id', $this->proveedorId))
            ->where('resultado_tipo', 'NORMAL')
            ->get();

        $calidadPromedio = $analisisNormales->isEmpty() ? null : [
            'densidad' => round((float) $analisisNormales->avg('resultado_densidad'), 3),
            'grasa' => round((float) $analisisNormales->avg('resultado_grasa'), 2),
            'muestras' => $analisisNormales->count(),
        ];

        $ubicaciones = UbicacionProveedor::where('proveedor_id', $this->proveedorId)->orderByDesc('activa')->orderByDesc('actual')->orderBy('created_at')->get();

        $ubicacionParaBaja = $this->ubicacionParaDarDeBajaId !== null
            ? $ubicaciones->firstWhere('id', $this->ubicacionParaDarDeBajaId)
            : null;

        $activasRestantesParaBaja = $ubicacionParaBaja !== null
            ? $ubicaciones->where('activa', true)->where('id', '!=', $ubicacionParaBaja->id)
            : collect();

        return view('livewire.proveedores.ficha', [
            'proveedor' => $proveedor,
            'calidadPromedio' => $calidadPromedio,
            'ubicaciones' => $ubicaciones,
            'ubicacionParaBaja' => $ubicacionParaBaja,
            'activasRestantesParaBaja' => $activasRestantesParaBaja,
        ])->layout('layouts.app', ['title' => $proveedor->nombre]);
    }
}
