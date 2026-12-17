<?php

declare(strict_types=1);

namespace App\Livewire\Inventario;

use App\Application\Inventario\ConsultarKardex;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\ProductoVenta;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Kardex valorizado (costo promedio ponderado) de un insumo o de un producto de venta, con su
 * saldo inicial del rango, entradas, salidas y saldo después de cada movimiento. `articulo` es
 * "insumo:{id}" o "producto:{id}" para elegir de una sola lista.
 */
class Kardex extends Component
{
    #[Url]
    public string $articulo = '';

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
            $this->desde = now()->startOfMonth()->format('Y-m-d');
        }
    }

    private function fecha(string $valor): ?\DateTimeImmutable
    {
        try {
            return $valor !== '' ? new \DateTimeImmutable($valor) : null;
        } catch (\Exception) {
            return null;
        }
    }

    public function render(ConsultarKardex $consultar)
    {
        $insumos = InsumoLacteo::orderBy('nombre_insumo')->get();
        $productos = ProductoVenta::orderBy('nombre')->get();

        [$tipo, $id] = array_pad(explode(':', $this->articulo, 2), 2, '');
        $kardex = null;
        $nombre = $unidad = '';
        $stockRegistrado = null;

        if ($tipo === 'insumo' && ($insumo = $insumos->firstWhere('id', $id)) !== null) {
            $kardex = $consultar->deInsumo($insumo->id, $this->fecha($this->desde), $this->fecha($this->hasta), (float) $insumo->precio_por_unidad);
            $nombre = $insumo->nombre_insumo;
            $unidad = $insumo->unidad_medida->abreviatura();
            $stockRegistrado = (float) $insumo->cantidad_disponible;
        } elseif ($tipo === 'producto' && ($producto = $productos->firstWhere('id', $id)) !== null) {
            $kardex = $consultar->deProducto($producto->id, $this->fecha($this->desde), $this->fecha($this->hasta));
            $nombre = $producto->nombre;
            $unidad = $producto->unidad_medida->abreviatura();
            $stockRegistrado = (float) $producto->stock_propio;
        }

        // El saldo calculado se compara con el stock actual solo si el rango llega hasta hoy.
        $hastaHoy = $this->hasta === '' || $this->hasta >= now()->format('Y-m-d');

        return view('livewire.inventario.kardex', [
            'insumos' => $insumos,
            'productos' => $productos,
            'kardex' => $kardex,
            'nombre' => $nombre,
            'unidad' => $unidad,
            'descuadre' => $kardex !== null && $hastaHoy && abs($kardex->saldoFinalCantidad - $stockRegistrado) > 0.0001
                ? $stockRegistrado
                : null,
        ])->layout('layouts.app', ['title' => 'Kardex de inventario']);
    }
}
