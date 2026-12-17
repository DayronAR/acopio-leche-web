<?php

declare(strict_types=1);

namespace App\Livewire\Pagos;

use App\Application\Pagos\RegistrarPago;
use App\Domain\Services\CicloSemanal;
use App\Infrastructure\Persistence\Eloquent\Liquidacion;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;

class Index extends Component
{
    #[Url]
    public string $semanaInicio = '';

    public ?string $liquidacionSeleccionadaId = null;

    public string $monto = '';

    public string $metodoPago = 'EFECTIVO';

    public string $notas = '';

    public function mount(): void
    {
        if ($this->semanaInicio === '') {
            $this->semanaInicio = CicloSemanal::inicioDeSemana(now()->toImmutable())->format('Y-m-d');
        }
    }

    public function semanaAnterior(): void
    {
        $this->semanaInicio = (new \DateTimeImmutable($this->semanaInicio))->modify('-7 days')->format('Y-m-d');
    }

    public function semanaSiguiente(): void
    {
        $this->semanaInicio = (new \DateTimeImmutable($this->semanaInicio))->modify('+7 days')->format('Y-m-d');
    }

    public function prepararPago(string $liquidacionId): void
    {
        $liquidacion = Liquidacion::findOrFail($liquidacionId);

        $this->liquidacionSeleccionadaId = $liquidacionId;
        $this->monto = (string) $liquidacion->monto_final;
        $this->metodoPago = 'EFECTIVO';
        $this->notas = '';
    }

    public function cancelarPago(): void
    {
        $this->reset(['liquidacionSeleccionadaId', 'monto', 'metodoPago', 'notas']);
    }

    public function registrarPago(RegistrarPago $casoDeUso): void
    {
        $this->validate([
            'monto' => ['required', 'numeric', 'min:0.01'],
            'metodoPago' => ['required', 'in:EFECTIVO,DEPOSITO'],
            'notas' => ['nullable', 'string', 'max:255'],
        ]);

        $liquidacion = Liquidacion::findOrFail($this->liquidacionSeleccionadaId);

        $casoDeUso->ejecutar(
            liquidacionId: $liquidacion->id,
            proveedorId: $liquidacion->proveedor_id,
            monto: (float) $this->monto,
            encargadoId: Auth::id(),
            fechaHora: new \DateTimeImmutable('now'),
            metodoPago: $this->metodoPago,
            notas: $this->notas,
        );

        $this->reset(['liquidacionSeleccionadaId', 'monto', 'metodoPago', 'notas']);
        session()->flash('mensaje', 'Pago registrado correctamente.');
    }

    public function render()
    {
        $inicio = new \DateTimeImmutable($this->semanaInicio);
        $fin = $inicio->modify('+6 days');

        $liquidaciones = Liquidacion::with(['proveedor', 'pagos'])
            ->whereDate('semana_inicio', $this->semanaInicio)
            ->get()
            ->sortBy(fn ($l) => $l->proveedor?->nombre);

        return view('livewire.pagos.index', [
            'liquidaciones' => $liquidaciones,
            'inicio' => $inicio,
            'fin' => $fin,
        ])->layout('layouts.app', ['title' => 'Pagos']);
    }
}
