<?php

declare(strict_types=1);

namespace App\Livewire\Liquidaciones;

use App\Application\Liquidaciones\GenerarLiquidacionesSemana;
use App\Domain\Services\CicloSemanal;
use App\Infrastructure\Persistence\Eloquent\Liquidacion;
use Livewire\Attributes\Url;
use Livewire\Component;

class Index extends Component
{
    #[Url]
    public string $semanaInicio = '';

    /** @var array<int, array{proveedorId: string, error: ?string}> */
    public array $errores = [];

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

    public function generar(GenerarLiquidacionesSemana $casoDeUso): void
    {
        $resultados = $casoDeUso->ejecutar(new \DateTimeImmutable($this->semanaInicio));

        $this->errores = collect($resultados)
            ->reject->fueExitoso()
            ->map(fn ($r) => ['proveedorId' => $r->proveedorId, 'error' => $r->error])
            ->values()
            ->all();

        $exitosos = collect($resultados)->filter->fueExitoso()->count();
        session()->flash('mensaje', "Se generaron {$exitosos} liquidación(es). ".count($this->errores).' con error.');
    }

    public function render()
    {
        $inicio = new \DateTimeImmutable($this->semanaInicio);
        $fin = $inicio->modify('+6 days');

        $liquidaciones = Liquidacion::with(['proveedor', 'pagos'])
            ->whereDate('semana_inicio', $this->semanaInicio)
            ->get()
            ->sortBy(fn ($l) => $l->proveedor?->nombre);

        return view('livewire.liquidaciones.index', [
            'liquidaciones' => $liquidaciones,
            'inicio' => $inicio,
            'fin' => $fin,
        ])->layout('layouts.app', ['title' => 'Liquidaciones']);
    }
}
