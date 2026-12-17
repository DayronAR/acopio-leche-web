<?php

declare(strict_types=1);

namespace App\Livewire\Reclamos;

use App\Application\Reclamos\ResolverReclamo;
use App\Domain\Enums\EstadoReclamo;
use App\Domain\Exceptions\ReclamoInvalidoException;
use App\Infrastructure\Persistence\Eloquent\Reclamo;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Reclamos de los productores (Fase 9), solo ADMINISTRADOR (lo exige la ruta). Por defecto muestra
 * los pendientes. Al abrir uno se ve su detalle y la foto, y se acepta o rechaza con una respuesta
 * obligatoria (ResolverReclamo: aceptar uno de litros corrige la entrega y recalcula la
 * liquidación si todavía no se pagó).
 */
class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $vista = 'pendientes';

    public ?string $reclamoAbiertoId = null;

    public string $respuesta = '';

    public function updatingVista(): void
    {
        $this->resetPage();
    }

    public function abrir(string $id): void
    {
        $this->reclamoAbiertoId = $id;
        $this->respuesta = '';
        $this->resetErrorBag();
    }

    public function cerrar(): void
    {
        $this->reset(['reclamoAbiertoId', 'respuesta']);
    }

    public function aceptar(ResolverReclamo $casoDeUso): void
    {
        $this->resolver($casoDeUso, true);
    }

    public function rechazar(ResolverReclamo $casoDeUso): void
    {
        $this->resolver($casoDeUso, false);
    }

    private function resolver(ResolverReclamo $casoDeUso, bool $aceptar): void
    {
        $this->validate(['respuesta' => ['required', 'string', 'max:1000']], [], ['respuesta' => 'respuesta']);

        try {
            $resumen = $casoDeUso->ejecutar((string) $this->reclamoAbiertoId, $aceptar, $this->respuesta, (string) Auth::id());
        } catch (ReclamoInvalidoException $e) {
            $this->addError('respuesta', $e->getMessage());

            return;
        }

        $this->cerrar();
        session()->flash('mensaje', $resumen);
    }

    public function render()
    {
        $reclamos = Reclamo::with(['proveedor', 'entrega', 'liquidacion'])
            ->when($this->vista === 'pendientes', fn ($q) => $q->where('estado', EstadoReclamo::PENDIENTE->value))
            ->orderByDesc('fecha')
            ->paginate(20);

        return view('livewire.reclamos.index', [
            'reclamos' => $reclamos,
            'abierto' => $this->reclamoAbiertoId === null
                ? null
                : Reclamo::with(['proveedor', 'entrega', 'liquidacion', 'usuario', 'resolutor'])->find($this->reclamoAbiertoId),
            'pendientes' => Reclamo::where('estado', EstadoReclamo::PENDIENTE->value)->count(),
        ])->layout('layouts.app', ['title' => 'Reclamos']);
    }
}
