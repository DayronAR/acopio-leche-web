<?php

declare(strict_types=1);

namespace App\Livewire\Ventas;

use App\Application\Ventas\AnularVenta;
use App\Domain\Exceptions\VentaYaAnuladaException;
use App\Domain\ValueObjects\ResumenComprobante;
use App\Domain\VentaLinea as VentaLineaDominio;
use App\Infrastructure\Persistence\Eloquent\Venta;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * EXTENSIÓN PROPUESTA (Fase 3, pendiente de validar con el interesado): sin "editar" — una venta
 * es un hecho histórico con precios congelados. La única acción sobre una fila existente es
 * anular (baja lógica, repone stock — ver AnularVenta), con motivo obligatorio vía modal (nunca
 * un simple wire:confirm del navegador para esta acción, mismo criterio que dar de baja un
 * insumo).
 *
 * EXTENSIÓN PROPUESTA (Fase 4, pendiente de validar con el interesado): `descargarComprobante`
 * genera el PDF del comprobante interno bajo demanda (mismo patrón que Livewire\Reportes\Index:
 * Pdf::loadView + streamDownload, sin pantalla nueva) — funciona también para ventas anuladas,
 * que se siguen pudiendo consultar (con el sello "ANULADA" y el motivo).
 */
class Index extends Component
{
    public ?string $ventaIdParaAnular = null;

    public string $motivoAnulacion = '';

    public function abrirModalAnular(string $id): void
    {
        $this->ventaIdParaAnular = $id;
        $this->motivoAnulacion = '';
        $this->resetErrorBag();
    }

    public function cancelarAnular(): void
    {
        $this->reset(['ventaIdParaAnular', 'motivoAnulacion']);
    }

    public function confirmarAnular(AnularVenta $casoDeUso): void
    {
        $this->validate([
            'motivoAnulacion' => ['required', 'string', 'max:255'],
        ], [], ['motivoAnulacion' => 'motivo']);

        try {
            $casoDeUso->ejecutar($this->ventaIdParaAnular, $this->motivoAnulacion, (string) Auth::id(), now()->toImmutable());
        } catch (VentaYaAnuladaException $e) {
            $this->addError('motivoAnulacion', $e->getMessage());

            return;
        }

        $this->cancelarAnular();
        session()->flash('mensaje', 'Venta anulada: el stock fue repuesto.');
    }

    public function descargarComprobante(string $ventaId)
    {
        $venta = Venta::with(['lineas.productoVenta', 'usuario', 'usuarioAnulacion'])->findOrFail($ventaId);

        $lineasDominio = $venta->lineas->map(fn ($l) => new VentaLineaDominio(
            id: $l->id,
            productoVentaId: $l->producto_venta_id,
            cantidad: $l->cantidad,
            precioAplicado: $l->precio_aplicado,
            tipoPrecio: $l->tipo_precio,
            subtotal: $l->subtotal,
            tipoAfectacionIgv: $l->tipo_afectacion_igv,
            tasaIgv: $l->tasa_igv,
        ))->all();

        $pdf = Pdf::loadView('ventas.pdf.comprobante', [
            'venta' => $venta,
            'resumen' => ResumenComprobante::desde($lineasDominio),
            'emisorRazonSocial' => config('comprobantes.emisor.razon_social'),
            'emisorRuc' => config('comprobantes.emisor.ruc'),
            'emisorDireccion' => config('comprobantes.emisor.direccion'),
        ]);

        return response()->streamDownload(fn () => print ($pdf->output()), "{$venta->serie}-{$venta->correlativo}.pdf");
    }

    public function render()
    {
        return view('livewire.ventas.index', [
            'ventas' => Venta::with(['lineas.productoVenta', 'usuario'])
                ->orderByDesc('fecha')
                ->get(),
        ])->layout('layouts.app', ['title' => 'Ventas']);
    }
}
