<?php

declare(strict_types=1);

namespace App\Livewire\InsumosLacteos;

use App\Application\InsumosLacteos\CrearInsumoLacteo;
use App\Application\InsumosLacteos\DarDeBajaInsumo;
use App\Application\InsumosLacteos\GuardarInsumoLacteo;
use App\Application\InsumosLacteos\ReactivarInsumo;
use App\Application\InsumosLacteos\RegistrarIngresoDesdeAcopio;
use App\Domain\Enums\OrigenIngresoInsumo;
use App\Domain\Enums\UnidadMedida;
use App\Domain\Exceptions\ConfirmacionStockRequeridaException;
use App\Domain\Exceptions\InsumoEnRecetasActivasException;
use App\Domain\Exceptions\TransicionEstadoInsumoInvalidaException;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): el modal ad-hoc
 * "Registrar ingreso" que existía aquí antes se reemplazó por la sección Compras (ver
 * App\Livewire\Compras) para insumos de origen COMPRA. Este listado conserva SOLO el modal de
 * "Ingreso desde acopio", exclusivo para insumos de origen ACOPIO (la leche) — nunca se compran
 * con comprobante.
 *
 * Listado + modal de crear/editar en la misma pantalla (rediseño a modales, ver conversación,
 * mismo patrón que App\Livewire\Acopiadores\Index). App\Livewire\InsumosLacteos\Formulario ya
 * no existe, se fusionó aquí.
 */
class Index extends Component
{
    // Modal "Ingreso desde acopio" — solo para insumos de origen ACOPIO.
    public ?string $insumoIdParaIngresoAcopio = null;

    public string $nombreInsumoParaIngresoAcopio = '';

    public string $cantidadIngresoAcopio = '';

    public string $precioUnitarioIngresoAcopio = '';

    public string $fechaIngresoAcopio = '';

    public string $notasIngresoAcopio = '';

    // Filtro del listado: por defecto oculta los insumos dados de baja.
    #[Url(as: 'inactivos')]
    public bool $mostrarDadosDeBaja = false;

    // Modal "Dar de baja" — dos pasos si hay stock: primero pide confirmar la baja, y si el
    // insumo tiene stock > 0, exige una segunda confirmación explícita antes de reintentar.
    public ?string $insumoIdParaBaja = null;

    public string $nombreInsumoParaBaja = '';

    public ?string $mensajeStockBaja = null;

    public bool $confirmarBajaConStock = false;

    public ?string $errorBaja = null;

    // Modal "Crear/editar insumo".
    public bool $mostrarFormulario = false;

    public ?string $insumoId = null;

    public string $nombreInsumo = '';

    public string $unidadMedida = '';

    public string $precioPorUnidad = '';

    public string $stockMinimo = '0';

    public string $cantidadInicial = '0';

    public string $origenIngreso = 'COMPRA';

    public function mount(): void
    {
        if (request()->boolean('crear')) {
            $this->nuevo();

            return;
        }

        $editarId = request()->query('editar');

        if (is_string($editarId)) {
            $this->editar($editarId);
        }
    }

    public function nuevo(): void
    {
        $this->reset(['insumoId', 'nombreInsumo', 'unidadMedida', 'precioPorUnidad', 'cantidadInicial']);
        $this->stockMinimo = '0';
        $this->origenIngreso = 'COMPRA';
        $this->resetErrorBag();
        $this->mostrarFormulario = true;
    }

    public function editar(string $insumoId): void
    {
        $modelo = InsumoLacteo::findOrFail($insumoId);

        $this->resetErrorBag();
        $this->insumoId = $modelo->id;
        $this->nombreInsumo = $modelo->nombre_insumo;
        $this->unidadMedida = $modelo->unidad_medida->value;
        $this->precioPorUnidad = (string) $modelo->precio_por_unidad;
        $this->stockMinimo = (string) $modelo->stock_minimo;
        $this->origenIngreso = $modelo->origen_ingreso->value;
        $this->mostrarFormulario = true;
    }

    public function cancelarFormulario(): void
    {
        $this->mostrarFormulario = false;
    }

    public function guardar(GuardarInsumoLacteo $guardarInsumo, CrearInsumoLacteo $crearInsumo): void
    {
        $reglas = [
            'nombreInsumo' => ['required', 'string', 'max:150'],
            'unidadMedida' => ['required', Rule::enum(UnidadMedida::class)],
            'precioPorUnidad' => ['required', 'numeric', 'min:0.01'],
            'stockMinimo' => ['required', 'numeric', 'min:0'],
        ];

        if ($this->insumoId === null) {
            $reglas['cantidadInicial'] = ['required', 'numeric', 'min:0'];
            $reglas['origenIngreso'] = ['required', Rule::enum(OrigenIngresoInsumo::class)];
        }

        $this->validate($reglas);

        if ($this->insumoId === null) {
            $crearInsumo->ejecutar(
                nombreInsumo: $this->nombreInsumo,
                unidadMedida: UnidadMedida::from($this->unidadMedida),
                precioPorUnidad: (float) $this->precioPorUnidad,
                stockMinimo: (float) $this->stockMinimo,
                cantidadInicial: (float) $this->cantidadInicial,
                origenIngreso: OrigenIngresoInsumo::from($this->origenIngreso),
            );
        } else {
            $guardarInsumo->ejecutar(
                id: $this->insumoId,
                nombreInsumo: $this->nombreInsumo,
                unidadMedida: UnidadMedida::from($this->unidadMedida),
                precioPorUnidad: (float) $this->precioPorUnidad,
                stockMinimo: (float) $this->stockMinimo,
            );
        }

        $this->mostrarFormulario = false;
        session()->flash('mensaje', 'Insumo guardado correctamente.');
    }

    public function prepararIngresoAcopio(string $insumoId): void
    {
        $insumo = InsumoLacteo::findOrFail($insumoId);

        $this->insumoIdParaIngresoAcopio = $insumo->id;
        $this->nombreInsumoParaIngresoAcopio = $insumo->nombre_insumo;
        $this->cantidadIngresoAcopio = '';
        $this->precioUnitarioIngresoAcopio = (string) $insumo->precio_por_unidad;
        $this->fechaIngresoAcopio = now()->format('Y-m-d');
        $this->notasIngresoAcopio = '';
        $this->resetErrorBag();
    }

    public function cancelarIngresoAcopio(): void
    {
        $this->reset(['insumoIdParaIngresoAcopio', 'nombreInsumoParaIngresoAcopio', 'cantidadIngresoAcopio', 'precioUnitarioIngresoAcopio', 'fechaIngresoAcopio', 'notasIngresoAcopio']);
    }

    public function registrarIngresoAcopio(RegistrarIngresoDesdeAcopio $casoDeUso): void
    {
        $this->validate([
            'cantidadIngresoAcopio' => ['required', 'numeric', 'min:0.01'],
            'precioUnitarioIngresoAcopio' => ['required', 'numeric', 'min:0.01'],
            'notasIngresoAcopio' => ['nullable', 'string', 'max:255'],
        ]);

        $casoDeUso->ejecutar(
            insumoId: $this->insumoIdParaIngresoAcopio,
            cantidad: (float) $this->cantidadIngresoAcopio,
            precioUnitario: (float) $this->precioUnitarioIngresoAcopio,
            // Siempre hoy: el ingreso de leche del acopio es la de ese día.
            fecha: new \DateTimeImmutable('today'),
            notas: $this->notasIngresoAcopio !== '' ? $this->notasIngresoAcopio : null,
        );

        $this->cancelarIngresoAcopio();
        session()->flash('mensaje', 'Ingreso de acopio registrado: el stock quedó actualizado.');
    }

    public function abrirModalBaja(string $insumoId): void
    {
        $insumo = InsumoLacteo::findOrFail($insumoId);

        $this->insumoIdParaBaja = $insumo->id;
        $this->nombreInsumoParaBaja = $insumo->nombre_insumo;
        $this->mensajeStockBaja = null;
        $this->confirmarBajaConStock = false;
        $this->errorBaja = null;
    }

    public function cancelarBaja(): void
    {
        $this->reset(['insumoIdParaBaja', 'nombreInsumoParaBaja', 'mensajeStockBaja', 'confirmarBajaConStock', 'errorBaja']);
    }

    public function confirmarBaja(DarDeBajaInsumo $casoDeUso): void
    {
        try {
            $casoDeUso->ejecutar($this->insumoIdParaBaja, (string) Auth::id(), $this->confirmarBajaConStock);
        } catch (ConfirmacionStockRequeridaException $e) {
            $this->mensajeStockBaja = "Este insumo tiene {$e->cantidadDisponible} {$e->unidadMedida->abreviatura()} en stock. No se generará ningún ajuste automático.";

            return;
        } catch (InsumoEnRecetasActivasException|TransicionEstadoInsumoInvalidaException $e) {
            $this->errorBaja = $e->getMessage();

            return;
        }

        $this->cancelarBaja();
        session()->flash('mensaje', 'Insumo dado de baja.');
    }

    public function reactivar(string $id, ReactivarInsumo $casoDeUso): void
    {
        $casoDeUso->ejecutar($id, (string) Auth::id());

        session()->flash('mensaje', 'Insumo reactivado.');
    }

    public function render()
    {
        return view('livewire.insumos-lacteos.index', [
            'insumos' => InsumoLacteo::when(! $this->mostrarDadosDeBaja, fn ($q) => $q->where('activo', true))
                ->orderBy('nombre_insumo')
                ->get(),
            'unidades' => UnidadMedida::cases(),
            'origenesIngreso' => OrigenIngresoInsumo::cases(),
        ])->layout('layouts.app', ['title' => 'Insumos']);
    }
}
