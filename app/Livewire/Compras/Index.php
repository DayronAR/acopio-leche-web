<?php

declare(strict_types=1);

namespace App\Livewire\Compras;

use App\Application\Compras\AnularCompra;
use App\Application\Compras\RegistrarCompra;
use App\Domain\Enums\OrigenIngresoInsumo;
use App\Domain\Exceptions\CompraYaAnuladaException;
use App\Domain\Exceptions\StockInsumoInsuficienteParaAnularCompraException;
use App\Infrastructure\Persistence\Eloquent\Compra;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use Illuminate\Support\Facades\Auth;
use App\Support\Correlativos;
use Livewire\Component;

/**
 * Listado + modal de registrar compra en la misma pantalla (rediseño a modales, ver
 * conversación, mismo patrón que App\Livewire\Recetas\Index). App\Livewire\Compras\Formulario
 * ya no existe, se fusionó aquí. No hay edición de compras, solo registro y anulación.
 */
class Index extends Component
{
    public ?string $compraIdParaAnular = null;

    public string $motivoAnulacion = '';

    /** @var list<string> */
    public array $erroresAnulacion = [];

    public bool $mostrarFormulario = false;

    public string $numeroComprobante = '';

    public string $fecha = '';

    /** @var array<int, array{insumoId: string, cantidad: string, costoUnitario: string}> */
    public array $lineas = [];

    public string $insumoParaAgregar = '';

    public string $cantidadParaAgregar = '';

    public string $costoUnitarioParaAgregar = '';

    public function mount(): void
    {
        if (request()->boolean('crear')) {
            $this->nuevo();
        }
    }

    public function nuevo(): void
    {
        $this->reset([
            'numeroComprobante', 'lineas',
            'insumoParaAgregar', 'cantidadParaAgregar', 'costoUnitarioParaAgregar',
        ]);
        $this->fecha = now()->format('Y-m-d');
        $this->resetErrorBag();
        $this->mostrarFormulario = true;
    }

    public function cancelarFormulario(): void
    {
        $this->mostrarFormulario = false;
    }

    public function agregarLinea(): void
    {
        $this->validate([
            'insumoParaAgregar' => ['required', 'uuid'],
            'cantidadParaAgregar' => ['required', 'numeric', 'min:0.0001'],
            'costoUnitarioParaAgregar' => ['required', 'numeric', 'min:0.01'],
        ], [], [
            'insumoParaAgregar' => 'insumo',
            'cantidadParaAgregar' => 'cantidad',
            'costoUnitarioParaAgregar' => 'costo unitario',
        ]);

        foreach ($this->lineas as $linea) {
            if ($linea['insumoId'] === $this->insumoParaAgregar) {
                $this->addError('insumoParaAgregar', 'Ese insumo ya está en la compra.');

                return;
            }
        }

        $this->lineas[] = [
            'insumoId' => $this->insumoParaAgregar,
            'cantidad' => $this->cantidadParaAgregar,
            'costoUnitario' => $this->costoUnitarioParaAgregar,
        ];
        $this->insumoParaAgregar = '';
        $this->cantidadParaAgregar = '';
        $this->costoUnitarioParaAgregar = '';
    }

    public function quitarLinea(int $indice): void
    {
        unset($this->lineas[$indice]);
        $this->lineas = array_values($this->lineas);
    }

    public function guardar(RegistrarCompra $casoDeUso): void
    {
        $this->validate([
            'numeroComprobante' => ['nullable', 'string', 'max:50'],
            'lineas' => ['required', 'array', 'min:1'],
        ], [
            'lineas.required' => 'Agrega al menos un insumo a la compra.',
            'lineas.min' => 'Agrega al menos un insumo a la compra.',
        ]);

        try {
            $casoDeUso->ejecutar(
                // El del papel del proveedor; sin él, uno interno (C-AAMMDD-NN).
                numeroComprobante: trim($this->numeroComprobante) !== '' ? trim($this->numeroComprobante) : Correlativos::compraInterna(now()),
                lineas: array_map(fn (array $l) => [
                    'insumoId' => $l['insumoId'],
                    'cantidad' => (float) $l['cantidad'],
                    'costoUnitario' => (float) $l['costoUnitario'],
                ], $this->lineas),
                // Siempre hoy: la compra se registra el día que llega.
                fecha: new \DateTimeImmutable('today'),
                usuarioId: (string) Auth::id(),
            );
        } catch (\DomainException $e) {
            $this->addError('lineas', $e->getMessage());

            return;
        }

        $this->mostrarFormulario = false;
        session()->flash('mensaje', 'Compra registrada correctamente: el stock y el costo promedio quedaron actualizados.');
    }

    public function abrirModalAnular(string $id): void
    {
        $this->compraIdParaAnular = $id;
        $this->motivoAnulacion = '';
        $this->erroresAnulacion = [];
        $this->resetErrorBag();
    }

    public function cancelarAnular(): void
    {
        $this->reset(['compraIdParaAnular', 'motivoAnulacion', 'erroresAnulacion']);
    }

    public function confirmarAnular(AnularCompra $casoDeUso): void
    {
        $this->validate([
            'motivoAnulacion' => ['required', 'string', 'max:255'],
        ], [], ['motivoAnulacion' => 'motivo']);

        $this->erroresAnulacion = [];

        try {
            $casoDeUso->ejecutar($this->compraIdParaAnular, $this->motivoAnulacion, (string) Auth::id(), now()->toImmutable());
        } catch (CompraYaAnuladaException $e) {
            $this->addError('motivoAnulacion', $e->getMessage());

            return;
        } catch (StockInsumoInsuficienteParaAnularCompraException $e) {
            $this->erroresAnulacion = array_map(
                fn ($f) => "{$f->nombreInsumo}: aportó {$f->cantidadAportada}, hay {$f->cantidadDisponible} (faltan {$f->cantidadFaltante()})",
                $e->faltantes,
            );

            return;
        }

        $this->cancelarAnular();
        session()->flash('mensaje', 'Compra anulada: el stock fue repuesto y el costo promedio se recalculó.');
    }

    public function render()
    {
        return view('livewire.compras.index', [
            'compras' => Compra::with(['lineas.insumo', 'usuario'])
                ->orderByDesc('fecha')
                ->get(),
            'insumos' => InsumoLacteo::where('activo', true)
                ->where('origen_ingreso', OrigenIngresoInsumo::COMPRA->value)
                ->orderBy('nombre_insumo')
                ->get()
                ->keyBy('id'),
        ])->layout('layouts.app', ['title' => 'Compras']);
    }
}
