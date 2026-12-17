<?php

declare(strict_types=1);

namespace App\Livewire\Reportes;

use App\Domain\Services\CicloSemanal;
use App\Exports\EntregasExport;
use App\Exports\LiquidacionesExport;
use App\Infrastructure\Persistence\Eloquent\Entrega;
use App\Infrastructure\Persistence\Eloquent\Liquidacion;
use Barryvdh\DomPDF\Facade\Pdf;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

class Index extends Component
{
    public string $tipo = 'entregas';

    public string $desde = '';

    public string $hasta = '';

    public string $semanaInicio = '';

    public function mount(): void
    {
        $this->hasta = now()->format('Y-m-d');
        $this->desde = now()->subDays(6)->format('Y-m-d');
        $this->semanaInicio = CicloSemanal::inicioDeSemana(now()->toImmutable())->format('Y-m-d');
    }

    public function exportarExcel()
    {
        if ($this->tipo === 'entregas') {
            return Excel::download(
                new EntregasExport(new \DateTimeImmutable($this->desde), new \DateTimeImmutable($this->hasta)),
                'entregas.xlsx',
            );
        }

        return Excel::download(
            new LiquidacionesExport(new \DateTimeImmutable($this->semanaInicio)),
            'liquidaciones.xlsx',
        );
    }

    public function exportarPdf()
    {
        if ($this->tipo === 'entregas') {
            $desde = new \DateTimeImmutable($this->desde);
            $hasta = new \DateTimeImmutable($this->hasta);

            $pdf = Pdf::loadView('reportes.pdf.entregas', [
                'desde' => $desde,
                'hasta' => $hasta,
                'entregas' => Entrega::with(['proveedor', 'centroAcopio'])
                    ->whereDate('fecha', '>=', $desde->format('Y-m-d'))
                    ->whereDate('fecha', '<=', $hasta->format('Y-m-d'))
                    ->orderBy('fecha')
                    ->get(),
            ]);

            return response()->streamDownload(fn () => print ($pdf->output()), 'entregas.pdf');
        }

        $inicio = new \DateTimeImmutable($this->semanaInicio);
        $fin = $inicio->modify('+6 days');

        $pdf = Pdf::loadView('reportes.pdf.liquidaciones', [
            'inicio' => $inicio,
            'fin' => $fin,
            'liquidaciones' => Liquidacion::with(['proveedor', 'pagos'])
                ->whereDate('semana_inicio', $inicio->format('Y-m-d'))
                ->get()
                ->sortBy(fn ($l) => $l->proveedor?->nombre),
        ]);

        return response()->streamDownload(fn () => print ($pdf->output()), 'liquidaciones.pdf');
    }

    public function render()
    {
        $vistaPrevia = $this->tipo === 'entregas'
            ? Entrega::with(['proveedor', 'centroAcopio'])
                ->whereDate('fecha', '>=', $this->desde)
                ->whereDate('fecha', '<=', $this->hasta)
                ->orderByDesc('fecha')
                ->limit(15)
                ->get()
            : Liquidacion::with(['proveedor', 'pagos'])
                ->whereDate('semana_inicio', $this->semanaInicio)
                ->get()
                ->sortBy(fn ($l) => $l->proveedor?->nombre);

        return view('livewire.reportes.index', [
            'vistaPrevia' => $vistaPrevia,
        ])->layout('layouts.app', ['title' => 'Reportes']);
    }
}
