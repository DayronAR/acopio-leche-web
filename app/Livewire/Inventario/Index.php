<?php

declare(strict_types=1);

namespace App\Livewire\Inventario;

use App\Application\Inventario\RegistrarAjusteInventario;
use App\Domain\Enums\TipoAjusteInventario;
use App\Domain\Exceptions\AjusteDejariaStockNegativoException;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\ProductoVenta;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): consolida el stock
 * actual de insumos Y productos de venta en una sola vista (antes había que ir a dos pantallas
 * distintas), más el modal de "Ajuste de inventario" (merma, vencimiento, conteo físico).
 */
class Index extends Component
{
    public ?string $insumoIdParaAjuste = null;

    public string $nombreInsumoParaAjuste = '';

    public string $tipoAjuste = '';

    public string $sentidoAjuste = 'RESTAR';

    public string $cantidadAjuste = '';

    public string $motivoAjuste = '';

    public function abrirModalAjuste(string $insumoId): void
    {
        $insumo = InsumoLacteo::findOrFail($insumoId);

        $this->insumoIdParaAjuste = $insumo->id;
        $this->nombreInsumoParaAjuste = $insumo->nombre_insumo;
        $this->tipoAjuste = '';
        $this->sentidoAjuste = 'RESTAR';
        $this->cantidadAjuste = '';
        $this->motivoAjuste = '';
        $this->resetErrorBag();
    }

    public function cancelarAjuste(): void
    {
        $this->reset(['insumoIdParaAjuste', 'nombreInsumoParaAjuste', 'tipoAjuste', 'sentidoAjuste', 'cantidadAjuste', 'motivoAjuste']);
    }

    public function registrarAjuste(RegistrarAjusteInventario $casoDeUso): void
    {
        $this->validate([
            'tipoAjuste' => ['required', 'string'],
            'cantidadAjuste' => ['required', 'numeric', 'min:0.0001'],
            'motivoAjuste' => ['required', 'string', 'max:255'],
        ], [], ['tipoAjuste' => 'tipo', 'cantidadAjuste' => 'cantidad', 'motivoAjuste' => 'motivo']);

        $delta = $this->sentidoAjuste === 'RESTAR' ? -1 * (float) $this->cantidadAjuste : (float) $this->cantidadAjuste;

        try {
            $casoDeUso->ejecutar(
                insumoId: $this->insumoIdParaAjuste,
                tipoAjuste: TipoAjusteInventario::from($this->tipoAjuste),
                cantidadAjuste: $delta,
                motivo: $this->motivoAjuste,
                usuarioId: (string) Auth::id(),
                fecha: now()->toImmutable(),
            );
        } catch (AjusteDejariaStockNegativoException $e) {
            $this->addError('cantidadAjuste', $e->getMessage());

            return;
        }

        $this->cancelarAjuste();
        session()->flash('mensaje', 'Ajuste de inventario registrado.');
    }

    public function render()
    {
        return view('livewire.inventario.index', [
            'insumos' => InsumoLacteo::where('activo', true)->orderBy('nombre_insumo')->get(),
            'productos' => ProductoVenta::where('estado', 'CONFIGURADO')->orderBy('nombre')->get(),
            'tiposAjuste' => TipoAjusteInventario::cases(),
        ])->layout('layouts.app', ['title' => 'Inventario']);
    }
}
