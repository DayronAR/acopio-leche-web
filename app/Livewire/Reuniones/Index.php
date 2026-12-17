<?php

declare(strict_types=1);

namespace App\Livewire\Reuniones;

use App\Application\Reuniones\GuardarReunion;
use App\Domain\Enums\TipoEvento;
use App\Infrastructure\Persistence\Eloquent\Reunion;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Listado + modal de crear/editar en la misma pantalla (rediseño a modales, ver conversación,
 * mismo patrón que App\Livewire\Acopiadores\Index). App\Livewire\Reuniones\Formulario ya no
 * existe, se fusionó aquí.
 */
class Index extends Component
{
    public bool $mostrarFormulario = false;

    public ?string $reunionId = null;

    public string $tipo = TipoEvento::REUNION->value;

    public string $tema = '';

    public string $fecha = '';

    public string $horaInicio = '';

    public string $horaFin = '';

    public string $lugar = '';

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
        $this->reset(['reunionId', 'tema', 'fecha', 'horaInicio', 'horaFin', 'lugar']);
        $this->tipo = TipoEvento::REUNION->value;
        $this->resetErrorBag();
        $this->mostrarFormulario = true;
    }

    public function editar(string $reunionId): void
    {
        $modelo = Reunion::findOrFail($reunionId);

        $this->resetErrorBag();
        $this->reunionId = $modelo->id;
        $this->tipo = $modelo->tipo->value;
        $this->tema = $modelo->tema;
        $this->fecha = $modelo->fecha->format('Y-m-d');
        $this->horaInicio = $this->minutosAHora($modelo->hora_inicio_minutos);
        $this->horaFin = $this->minutosAHora($modelo->hora_fin_minutos);
        $this->lugar = $modelo->lugar;
        $this->mostrarFormulario = true;
    }

    public function cancelarFormulario(): void
    {
        $this->mostrarFormulario = false;
    }


    /**
     * Se planifica para hoy o un día siguiente, nunca para atrás. Al editar, si la fecha guardada
     * ya pasó y no se cambió, se deja guardar igual (corregir el tema de una reunión pasada).
     */
    private function reglaFecha(?string $fechaGuardada): array
    {
        return $fechaGuardada !== null && $fechaGuardada === $this->fecha
            ? ['required', 'date']
            : ['required', 'date', 'after_or_equal:today'];
    }

    public function guardar(GuardarReunion $casoDeUso): void
    {
        $this->validate([
            'tipo' => ['required', Rule::enum(TipoEvento::class)],
            'tema' => ['required', 'string', 'max:150'],
            'fecha' => $this->reglaFecha($this->reunionId ? \App\Infrastructure\Persistence\Eloquent\Reunion::find($this->reunionId)?->fecha?->format('Y-m-d') : null),
            'horaInicio' => ['required', 'date_format:H:i'],
            'horaFin' => ['required', 'date_format:H:i', 'after:horaInicio'],
            'lugar' => ['required', 'string', 'max:150'],
        ], [
            'fecha.after_or_equal' => 'La reunión es para hoy o un día siguiente, no para una fecha pasada.',
        ]);

        $casoDeUso->ejecutar(
            id: $this->reunionId,
            tipo: TipoEvento::from($this->tipo),
            tema: $this->tema,
            fecha: new \DateTimeImmutable($this->fecha),
            horaInicioMinutos: $this->horaAMinutos($this->horaInicio),
            horaFinMinutos: $this->horaAMinutos($this->horaFin),
            lugar: $this->lugar,
        );

        $this->mostrarFormulario = false;
        session()->flash('mensaje', 'Reunión guardada correctamente.');
    }

    private function horaAMinutos(string $hora): int
    {
        [$horas, $minutos] = explode(':', $hora);

        return ((int) $horas * 60) + (int) $minutos;
    }

    private function minutosAHora(int $minutos): string
    {
        return sprintf('%02d:%02d', intdiv($minutos, 60), $minutos % 60);
    }

    public function render()
    {
        return view('livewire.reuniones.index', [
            'reuniones' => Reunion::orderBy('fecha', 'desc')->get(),
            'tipos' => TipoEvento::cases(),
        ])->layout('layouts.app', ['title' => 'Reuniones']);
    }
}
