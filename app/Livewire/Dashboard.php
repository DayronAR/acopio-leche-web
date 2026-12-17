<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Infrastructure\Persistence\Eloquent\AnalisisCalidad;
use App\Infrastructure\Persistence\Eloquent\Entrega;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use App\Infrastructure\Persistence\Eloquent\RutaAcopio;
use Illuminate\Support\Carbon;
use Livewire\Component;

/**
 * Panel de control del administrador (Fase 4, real): litros del día, alertas de calidad
 * activas, rutas en curso, proveedores sin entregar.
 */
class Dashboard extends Component
{
    public function render()
    {
        $hoy = Carbon::today();

        $litrosHoy = Entrega::whereDate('fecha', $hoy)
            ->whereIn('estado_tipo', ['Aceptada', 'EnTransitoAPlanta', 'Liquidada'])
            ->sum('volumen_litros');

        $alertasCalidad = AnalisisCalidad::whereDate('fecha', $hoy)
            ->whereIn('resultado_tipo', ['FUERA_DE_RANGO', 'ADULTERADA'])
            ->count();

        $rutasEnCurso = RutaAcopio::where('estado', 'EN_CURSO')->count();

        $totalActivos = Proveedor::where('activo', true)->count();
        $entregaronHoy = Entrega::whereDate('fecha', $hoy)
            ->whereIn('estado_tipo', ['Aceptada', 'EnTransitoAPlanta', 'Liquidada', 'Rechazada'])
            ->distinct('proveedor_id')
            ->count('proveedor_id');
        $proveedoresSinEntregar = max(0, $totalActivos - $entregaronHoy);

        // Litros aceptados de los últimos 7 días (hoy incluido), para el gráfico de barras.
        $desde = $hoy->copy()->subDays(6);
        $porDia = Entrega::whereDate('fecha', '>=', $desde)
            ->whereIn('estado_tipo', ['Aceptada', 'EnTransitoAPlanta', 'Liquidada'])
            ->selectRaw('DATE(fecha) as dia, SUM(volumen_litros) as litros')
            ->groupBy('dia')
            ->pluck('litros', 'dia');
        $litrosSemana = [];
        for ($i = 0; $i < 7; $i++) {
            $dia = $desde->copy()->addDays($i);
            $litrosSemana[] = [
                'etiqueta' => ucfirst($dia->locale('es')->isoFormat('ddd')),
                'fecha' => $dia->format('d/m'),
                'litros' => (float) ($porDia[$dia->toDateString()] ?? 0),
                'hoy' => $dia->isSameDay($hoy),
            ];
        }

        $entregasRecientes = Entrega::with(['proveedor', 'centroAcopio'])
            ->latest('fecha')
            ->latest('created_at')
            ->limit(8)
            ->get();

        return view('livewire.dashboard', [
            'litrosHoy' => (float) $litrosHoy,
            'alertasCalidad' => $alertasCalidad,
            'rutasEnCurso' => $rutasEnCurso,
            'proveedoresSinEntregar' => $proveedoresSinEntregar,
            'totalActivos' => $totalActivos,
            'entregasRecientes' => $entregasRecientes,
            'litrosSemana' => $litrosSemana,
        ])->layout('layouts.app', ['title' => 'Panel de control']);
    }
}
