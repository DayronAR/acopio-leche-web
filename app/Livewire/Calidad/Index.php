<?php

declare(strict_types=1);

namespace App\Livewire\Calidad;

use App\Application\Calidad\RegistrarAnalisisCalidad;
use App\Domain\Enums\CriterioAnalisis;
use App\Domain\Enums\OrigenDatoAnalisis;
use App\Domain\Enums\RolUsuario;
use App\Domain\LecturaCalidad;
use App\Infrastructure\Persistence\Eloquent\AnalisisCalidad;
use App\Infrastructure\Persistence\Eloquent\Entrega;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Análisis de calidad: todos los registrados (desde la web o subidos por la app móvil), con filtro
 * de solo alertas, y registro manual de un análisis desde oficina (RF-04/RF-05) para el
 * ADMINISTRADOR — reutiliza RegistrarAnalisisCalidad, así que el rechazo automático y las
 * sanciones por adulteración son las mismas que en cualquier otro camino.
 */
class Index extends Component
{
    use WithPagination;

    /** Cuántos días hacia atrás se ofrecen entregas para analizar. */
    private const DIAS_ENTREGAS_ANALIZABLES = 14;

    #[Url]
    public string $vista = '';

    public bool $mostrarFormulario = false;

    public string $entregaId = '';

    public string $densidad = '';

    public string $grasa = '';

    public string $proteina = '';

    public string $lactosa = '';

    public string $temperatura = '';

    public string $ph = '';

    public string $aguaAnadida = '';

    public string $criterio = 'ALEATORIO';

    public bool $firmaProductorPresente = true;

    public function updatingVista(): void
    {
        $this->resetPage();
    }

    public function nuevo(): void
    {
        $this->autorizarRegistro();
        $this->reset(['entregaId', 'densidad', 'grasa', 'proteina', 'lactosa', 'temperatura', 'ph', 'aguaAnadida', 'criterio', 'firmaProductorPresente']);
        $this->resetErrorBag();
        $this->mostrarFormulario = true;
    }

    public function cancelarFormulario(): void
    {
        $this->mostrarFormulario = false;
    }

    public function guardar(RegistrarAnalisisCalidad $casoDeUso): void
    {
        $this->autorizarRegistro();

        $this->validate([
            'entregaId' => ['required', 'uuid'],
            // Cada valor es opcional (al menos uno): se registra con lo que se midió.
            'densidad' => ['nullable', 'numeric', 'min:0'],
            'grasa' => ['nullable', 'numeric', 'min:0'],
            'proteina' => ['nullable', 'numeric', 'min:0'],
            'lactosa' => ['nullable', 'numeric', 'min:0'],
            'temperatura' => ['nullable', 'numeric'],
            'ph' => ['nullable', 'numeric', 'min:0', 'max:14'],
            'aguaAnadida' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [], [
            'entregaId' => 'entrega',
            'aguaAnadida' => 'agua añadida',
        ]);

        $valores = [$this->densidad, $this->grasa, $this->proteina, $this->lactosa, $this->temperatura, $this->ph, $this->aguaAnadida];
        if (collect($valores)->every(fn (string $v) => trim($v) === '')) {
            $this->addError('densidad', 'Ingresa al menos un valor del LactoScan.');

            return;
        }

        if (! $this->entregasAnalizables()->whereKey($this->entregaId)->exists()) {
            $this->addError('entregaId', 'La entrega ya tiene análisis o ya no se puede analizar.');

            return;
        }

        $resultado = $casoDeUso->ejecutar(
            entregaId: $this->entregaId,
            tecnicoId: (string) Auth::id(),
            fecha: new \DateTimeImmutable,
            lectura: new LecturaCalidad(
                densidad: $this->numero($this->densidad),
                grasa: $this->numero($this->grasa),
                proteina: $this->numero($this->proteina),
                lactosa: $this->numero($this->lactosa),
                temperatura: $this->numero($this->temperatura),
                ph: $this->numero($this->ph),
                porcentajeAguaAnadida: $this->numero($this->aguaAnadida),
            ),
            criterioSeleccion: CriterioAnalisis::MANUAL,
            origenDato: OrigenDatoAnalisis::INGRESO_MANUAL,
            firmaProductorPresente: $this->firmaProductorPresente,
        );

        $this->mostrarFormulario = false;
        session()->flash('mensaje', 'Análisis registrado. La entrega quedó como: '.class_basename($resultado->entrega->estado).'.');
    }

    private function numero(string $valor): ?float
    {
        return trim($valor) === '' ? null : (float) $valor;
    }

    public function render()
    {
        $analisis = AnalisisCalidad::with(['entrega.proveedor', 'entrega.centroAcopio'])
            ->when($this->vista === 'alertas', fn ($q) => $q->whereIn('resultado_tipo', ['FUERA_DE_RANGO', 'ADULTERADA']))
            ->orderByDesc('fecha')
            ->paginate(20);

        $puedeRegistrar = $this->puedeRegistrar();

        return view('livewire.calidad.index', [
            'analisis' => $analisis,
            'puedeRegistrar' => $puedeRegistrar,
            'entregasAnalizables' => $puedeRegistrar && $this->mostrarFormulario
                ? $this->entregasAnalizables()->with('proveedor')->orderByDesc('fecha')->get()
                : collect(),
            'criterios' => CriterioAnalisis::cases(),
        ])->layout('layouts.app', ['title' => 'Calidad']);
    }

    /** Entregas recientes sin análisis y en un estado que el análisis todavía puede cambiar (RN-20). */
    private function entregasAnalizables()
    {
        return Entrega::query()
            ->whereIn('estado_tipo', ['Pendiente', 'Aceptada', 'Rechazada'])
            ->whereDate('fecha', '>=', now()->subDays(self::DIAS_ENTREGAS_ANALIZABLES)->toDateString())
            ->whereDoesntHave('analisisCalidad');
    }

    private function puedeRegistrar(): bool
    {
        return Auth::user()?->rol === RolUsuario::ADMINISTRADOR;
    }

    private function autorizarRegistro(): void
    {
        abort_unless($this->puedeRegistrar(), 403);
    }
}
