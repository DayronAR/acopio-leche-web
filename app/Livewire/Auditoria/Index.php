<?php

declare(strict_types=1);

namespace App\Livewire\Auditoria;

use App\Infrastructure\Persistence\Eloquent\Compra;
use App\Infrastructure\Persistence\Eloquent\Entrega;
use App\Infrastructure\Persistence\Eloquent\EventoEstadoInsumo;
use App\Infrastructure\Persistence\Eloquent\MovimientoInsumo;
use App\Infrastructure\Persistence\Eloquent\PagoEntrega;
use App\Infrastructure\Persistence\Eloquent\PrecioTemporada;
use App\Infrastructure\Persistence\Eloquent\SancionAplicada;
use App\Infrastructure\Persistence\Eloquent\Venta;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Consulta de quién hizo qué (Fase 6): cancelaciones de entregas, cambios de precio, pagos
 * registrados, sanciones aplicadas. Solo lectura — no hay nada que registrar aquí.
 */
class Index extends Component
{
    #[Url]
    public string $tipo = 'cancelaciones';

    #[Url]
    public string $desde = '';

    #[Url]
    public string $hasta = '';

    public function mount(): void
    {
        if ($this->hasta === '') {
            $this->hasta = now()->format('Y-m-d');
        }

        if ($this->desde === '') {
            $this->desde = now()->subDays(30)->format('Y-m-d');
        }
    }

    public function render()
    {
        $registros = match ($this->tipo) {
            'cancelaciones' => Entrega::with('proveedor')
                ->whereNotNull('estado_cancelacion_fecha_hora')
                ->whereDate('estado_cancelacion_fecha_hora', '>=', $this->desde)
                ->whereDate('estado_cancelacion_fecha_hora', '<=', $this->hasta)
                ->with('estadoCancelacionPor')
                ->orderByDesc('estado_cancelacion_fecha_hora')
                ->get(),
            'precios' => PrecioTemporada::with('actualizadoPorUsuario')
                ->whereDate('updated_at', '>=', $this->desde)
                ->whereDate('updated_at', '<=', $this->hasta)
                ->orderByDesc('updated_at')
                ->get(),
            'pagos' => PagoEntrega::with(['proveedor', 'encargado'])
                ->whereDate('fecha_hora', '>=', $this->desde)
                ->whereDate('fecha_hora', '<=', $this->hasta)
                ->orderByDesc('fecha_hora')
                ->get(),
            'sanciones' => SancionAplicada::with('proveedor')
                ->whereDate('fecha', '>=', $this->desde)
                ->whereDate('fecha', '<=', $this->hasta)
                ->orderByDesc('fecha')
                ->get(),
            'insumos' => EventoEstadoInsumo::with(['insumo', 'usuario'])
                ->whereDate('fecha', '>=', $this->desde)
                ->whereDate('fecha', '<=', $this->hasta)
                ->orderByDesc('fecha')
                ->get(),
            'ventas' => Venta::with(['usuario', 'usuarioAnulacion'])
                ->whereDate('fecha', '>=', $this->desde)
                ->whereDate('fecha', '<=', $this->hasta)
                ->orderByDesc('fecha')
                ->get(),
            'compras' => Compra::with(['usuario', 'usuarioAnulacion', 'lineas.insumo'])
                ->whereDate('fecha', '>=', $this->desde)
                ->whereDate('fecha', '<=', $this->hasta)
                ->orderByDesc('fecha')
                ->get(),
            'ajustes-inventario' => MovimientoInsumo::with(['insumo', 'usuarioAjuste'])
                ->where('tipo', 'AJUSTE')
                ->whereDate('fecha', '>=', $this->desde)
                ->whereDate('fecha', '<=', $this->hasta)
                ->orderByDesc('fecha')
                ->get(),
            default => collect(),
        };

        return view('livewire.auditoria.index', [
            'registros' => $registros,
        ])->layout('layouts.app', ['title' => 'Auditoría']);
    }
}
