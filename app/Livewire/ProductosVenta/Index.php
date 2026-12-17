<?php

declare(strict_types=1);

namespace App\Livewire\ProductosVenta;

use App\Infrastructure\Persistence\Eloquent\ProductoVenta;
use Livewire\Component;

/**
 * Solo consulta: qué se vende, con qué receta, stock y precios. La edición del precio se hace
 * desde la Ficha técnica de la receta (App\Livewire\Recetas\Ficha), que crea o actualiza el
 * producto de venta vinculado — acá ya no se crea ni se edita nada.
 */
class Index extends Component
{
    public function render()
    {
        return view('livewire.productos-venta.index', [
            'productos' => ProductoVenta::with('receta')->orderBy('nombre')->get(),
        ])->layout('layouts.app', ['title' => 'Productos de venta']);
    }
}
