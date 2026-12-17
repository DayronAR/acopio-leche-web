<?php

declare(strict_types=1);

namespace App\Livewire\Recetas;

use App\Application\ProductosVenta\GuardarProductoVenta;
use App\Application\Recetas\CalcularCostosReceta;
use App\Domain\Enums\RolUsuario;
use App\Domain\Enums\TipoAfectacionIgv;
use App\Infrastructure\Persistence\Eloquent\ProductoVenta;
use App\Infrastructure\Persistence\Eloquent\Receta;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Precio de venta de la receta: se edita desde esta misma ficha (App\Application\ProductosVenta\
 * GuardarProductoVenta), que crea el ProductoVenta vinculado si todavía no existe, o lo
 * actualiza si ya existe — nunca se crea a mano desde una pantalla propia (ver
 * App\Livewire\ProductosVenta\Index, que ahora es de solo consulta).
 *
 * Solo ADMINISTRADOR puede editar: el proyecto no usa Policies/Gates para permisos (se verificó
 * antes de escribir esto), así que se sigue el mismo mecanismo que el resto de la app —
 * comparación directa contra RolUsuario — tanto en la vista (oculta los campos) como DENTRO del
 * método (para que llamarlo directo, sin pasar por la vista, también quede bloqueado).
 */
class Ficha extends Component
{
    public string $recetaId;

    public string $precioUnitario = '';

    public string $precioMayorista = '';

    public string $cantidadMinimaMayorista = '';

    public string $tipoAfectacionIgv = '';

    public function mount(string $receta): void
    {
        $this->recetaId = $receta;

        $productoVenta = ProductoVenta::where('receta_id', $receta)->first();

        if ($productoVenta !== null) {
            $this->precioUnitario = $productoVenta->precio_unitario !== null ? (string) $productoVenta->precio_unitario : '';
            $this->precioMayorista = $productoVenta->precio_mayorista !== null ? (string) $productoVenta->precio_mayorista : '';
            $this->cantidadMinimaMayorista = $productoVenta->cantidad_minima_mayorista !== null ? (string) $productoVenta->cantidad_minima_mayorista : '';
            $this->tipoAfectacionIgv = $productoVenta->tipo_afectacion_igv?->value ?? '';
        }
    }

    public function guardarPrecio(GuardarProductoVenta $casoDeUso): void
    {
        abort_unless(Auth::user()?->rol === RolUsuario::ADMINISTRADOR, 403);

        $this->resetErrorBag();

        $this->validate([
            'precioUnitario' => ['required', 'numeric', 'min:0.01'],
            'precioMayorista' => ['required', 'numeric', 'min:0.01'],
            'cantidadMinimaMayorista' => ['required', 'integer', 'min:2'],
            'tipoAfectacionIgv' => ['required', Rule::enum(TipoAfectacionIgv::class)],
        ]);

        try {
            $casoDeUso->ejecutar(
                recetaId: $this->recetaId,
                precioUnitario: (float) $this->precioUnitario,
                precioMayorista: (float) $this->precioMayorista,
                cantidadMinimaMayorista: (int) $this->cantidadMinimaMayorista,
                tipoAfectacionIgv: TipoAfectacionIgv::from($this->tipoAfectacionIgv),
            );
        } catch (\InvalidArgumentException $e) {
            $this->addError('precioUnitario', $e->getMessage());

            return;
        }

        session()->flash('mensaje', 'Precio de venta actualizado.');
    }

    public function render()
    {
        $receta = Receta::with('ingredientes.insumo')->findOrFail($this->recetaId);
        $costos = app(CalcularCostosReceta::class)->ejecutar($this->recetaId);

        return view('livewire.recetas.ficha', [
            'receta' => $receta,
            'costos' => $costos,
            'productoVenta' => ProductoVenta::where('receta_id', $this->recetaId)->first(),
            'tiposAfectacionIgv' => TipoAfectacionIgv::cases(),
        ])->layout('layouts.app', ['title' => $receta->nombre_producto]);
    }
}
