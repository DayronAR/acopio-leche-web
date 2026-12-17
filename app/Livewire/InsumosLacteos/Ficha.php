<?php

declare(strict_types=1);

namespace App\Livewire\InsumosLacteos;

use App\Application\InsumosLacteos\RegistrarIngresoDesdeAcopio;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\MovimientoInsumo;
use Livewire\Component;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): el modal ad-hoc de
 * ingreso que había aquí antes se reemplazó por "Ingreso desde acopio" (solo insumos de origen
 * ACOPIO). Los de origen COMPRA se reponen desde la sección Compras (enlace en la vista).
 */
class Ficha extends Component
{
    public string $insumoId;

    public bool $modalIngresoAcopioAbierto = false;

    public string $cantidadIngresoAcopio = '';

    public string $precioUnitarioIngresoAcopio = '';

    public string $fechaIngresoAcopio = '';

    public string $notasIngresoAcopio = '';

    public function mount(string $insumo): void
    {
        $this->insumoId = $insumo;
    }

    public function prepararIngresoAcopio(): void
    {
        $insumo = InsumoLacteo::findOrFail($this->insumoId);

        $this->modalIngresoAcopioAbierto = true;
        $this->cantidadIngresoAcopio = '';
        $this->precioUnitarioIngresoAcopio = (string) $insumo->precio_por_unidad;
        $this->fechaIngresoAcopio = now()->format('Y-m-d');
        $this->notasIngresoAcopio = '';
        $this->resetErrorBag();
    }

    public function cancelarIngresoAcopio(): void
    {
        $this->modalIngresoAcopioAbierto = false;
        $this->reset(['cantidadIngresoAcopio', 'precioUnitarioIngresoAcopio', 'fechaIngresoAcopio', 'notasIngresoAcopio']);
    }

    public function registrarIngresoAcopio(RegistrarIngresoDesdeAcopio $casoDeUso): void
    {
        $this->validate([
            'cantidadIngresoAcopio' => ['required', 'numeric', 'min:0.01'],
            'precioUnitarioIngresoAcopio' => ['required', 'numeric', 'min:0.01'],
            'notasIngresoAcopio' => ['nullable', 'string', 'max:255'],
        ]);

        $casoDeUso->ejecutar(
            insumoId: $this->insumoId,
            cantidad: (float) $this->cantidadIngresoAcopio,
            precioUnitario: (float) $this->precioUnitarioIngresoAcopio,
            // Siempre hoy: el ingreso de leche del acopio es la de ese día.
            fecha: new \DateTimeImmutable('today'),
            notas: $this->notasIngresoAcopio !== '' ? $this->notasIngresoAcopio : null,
        );

        $this->cancelarIngresoAcopio();
        session()->flash('mensaje', 'Ingreso de acopio registrado: el stock quedó actualizado.');
    }

    public function render()
    {
        $insumo = InsumoLacteo::findOrFail($this->insumoId);

        return view('livewire.insumos-lacteos.ficha', [
            'insumo' => $insumo,
            'movimientos' => MovimientoInsumo::with(['detalleProduccion.receta', 'detalleProduccion.produccion', 'compra', 'usuarioAjuste'])
                ->where('insumo_id', $this->insumoId)
                ->orderByDesc('fecha')
                ->get(),
        ])->layout('layouts.app', ['title' => $insumo->nombre_insumo]);
    }
}
