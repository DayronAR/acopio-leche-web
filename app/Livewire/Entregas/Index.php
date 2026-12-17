<?php

declare(strict_types=1);

namespace App\Livewire\Entregas;

use App\Infrastructure\Persistence\Eloquent\Entrega;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Solo consulta: el registro y la cancelación de entregas ya se hacen desde la app móvil
 * (RF-26, RN-20). Esta pantalla existe para que oficina pueda ver el detalle sin duplicar esa
 * lógica.
 */
class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $fecha = '';

    #[Url]
    public string $estado = '';

    public function updating(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $entregas = Entrega::with(['proveedor', 'acopiador', 'centroAcopio'])
            ->when($this->fecha !== '', fn ($q) => $q->whereDate('fecha', $this->fecha))
            ->when($this->estado !== '', fn ($q) => $q->where('estado_tipo', $this->estado))
            ->orderByDesc('fecha')
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('livewire.entregas.index', [
            'entregas' => $entregas,
            'estados' => ['Pendiente', 'Aceptada', 'Rechazada', 'NoRecogida', 'EnTransitoAPlanta', 'Liquidada', 'Cancelada'],
        ])->layout('layouts.app', ['title' => 'Entregas']);
    }
}
