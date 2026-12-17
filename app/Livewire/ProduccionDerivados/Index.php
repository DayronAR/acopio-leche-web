<?php

declare(strict_types=1);

namespace App\Livewire\ProduccionDerivados;

use App\Application\ProduccionDerivados\AnularProduccionDerivado;
use App\Application\ProduccionDerivados\CalcularConsumoProduccion;
use App\Application\ProduccionDerivados\RegistrarProduccionDerivado;
use App\Domain\Exceptions\ProduccionYaAnuladaException;
use App\Domain\Exceptions\RecetaDuplicadaEnProduccionException;
use App\Domain\Exceptions\StockInsuficienteException;
use App\Domain\Exceptions\StockProductoInsuficienteParaAnularException;
use App\Domain\ValueObjects\FaltanteInsumo;
use App\Domain\ValueObjects\RequerimientoInsumo;
use App\Infrastructure\Persistence\Eloquent\DetalleProduccionDerivado;
use App\Infrastructure\Persistence\Eloquent\Receta;
use Illuminate\Support\Facades\Auth;
use App\Support\Correlativos;
use Livewire\Component;

/**
 * Listado + modal de registrar producción en la misma pantalla (rediseño a modales, ver
 * conversación, mismo patrón que App\Livewire\Recetas\Index). App\Livewire\ProduccionDerivados\Formulario
 * ya no existe, se fusionó aquí. Sin "editar": una producción es un hecho histórico con costo
 * congelado (ver ProduccionDerivado). La única acción sobre una fila existente es anular — ahora
 * receta por receta (ver App\Domain\DetalleProduccionDerivado), no de la producción entera —
 * que sigue siendo un wire:confirm directo, no un modal.
 *
 * El listado muestra una fila por LÍNEA (receta) del día, no una fila por producción: cada línea
 * tiene su propio estado vigente/anulada.
 *
 * $lineas, $requerimientos y $faltantes se guardan como arrays planos, no como los value objects
 * del dominio: Livewire solo sabe serializar entre requests tipos nativos (array, Carbon, enums
 * de respaldo…), no clases propias del dominio — un objeto de dominio como propiedad pública
 * revienta con "Property type not supported".
 */
class Index extends Component
{
    public bool $mostrarFormulario = false;

    public string $codigoLote = '';

    public string $fechaProduccion = '';

    public string $observaciones = '';

    /** @var list<array{recetaId: string, cantidadUnidades: string}> */
    public array $lineas = [];

    /** @var list<array{insumoId: string, nombreInsumo: string, unidadAbreviatura: string, cantidadNecesaria: float, cantidadDisponible: float, alcanza: bool}> */
    public array $requerimientos = [];

    /** @var list<array{insumoId: string, nombreInsumo: string, unidadAbreviatura: string, cantidadNecesaria: float, cantidadDisponible: float, cantidadFaltante: float}> */
    public array $faltantes = [];

    public function mount(): void
    {
        if (request()->boolean('crear')) {
            $this->nuevo();
        }
    }

    public function nuevo(): void
    {
        $this->reset(['codigoLote', 'observaciones', 'lineas', 'requerimientos', 'faltantes']);
        $this->lineas = [['recetaId' => '', 'cantidadUnidades' => '1']];
        // La producción es de hoy y el lote se genera solo (L-AAMMDD-NN): no se escriben a mano.
        $this->fechaProduccion = now()->format('Y-m-d');
        $this->codigoLote = Correlativos::loteDeProduccion(now());
        $this->resetErrorBag();
        $this->mostrarFormulario = true;
    }

    public function cancelarFormulario(): void
    {
        $this->mostrarFormulario = false;
    }

    public function agregarLinea(): void
    {
        $this->lineas[] = ['recetaId' => '', 'cantidadUnidades' => '1'];
    }

    public function quitarLinea(int $indice, CalcularConsumoProduccion $casoDeUso): void
    {
        if (count($this->lineas) <= 1) {
            return;
        }

        unset($this->lineas[$indice]);
        $this->lineas = array_values($this->lineas);
        $this->faltantes = [];
        $this->actualizarVistaPrevia($casoDeUso);
    }

    public function updated(string $nombre, mixed $valor, CalcularConsumoProduccion $casoDeUso): void
    {
        if (str_starts_with($nombre, 'lineas.')) {
            $this->faltantes = [];
            $this->actualizarVistaPrevia($casoDeUso);
        }
    }

    private function actualizarVistaPrevia(CalcularConsumoProduccion $casoDeUso): void
    {
        $this->requerimientos = [];

        $lineasValidas = $this->lineasValidas();

        if ($lineasValidas === []) {
            return;
        }

        $this->requerimientos = array_map(
            fn (RequerimientoInsumo $r) => [
                'insumoId' => $r->insumoId,
                'nombreInsumo' => $r->nombreInsumo,
                'unidadAbreviatura' => $r->unidadMedida->abreviatura(),
                'cantidadNecesaria' => $r->cantidadNecesaria,
                'cantidadDisponible' => $r->cantidadDisponible,
                'alcanza' => $r->alcanza(),
            ],
            $casoDeUso->ejecutar($lineasValidas),
        );
    }

    /** @return list<array{recetaId: string, cantidadUnidades: int}> solo las líneas con receta elegida y cantidad válida */
    private function lineasValidas(): array
    {
        return array_values(array_filter(array_map(
            fn (array $linea) => ($linea['recetaId'] !== '' && $linea['cantidadUnidades'] !== '' && (int) $linea['cantidadUnidades'] > 0)
                ? ['recetaId' => $linea['recetaId'], 'cantidadUnidades' => (int) $linea['cantidadUnidades']]
                : null,
            $this->lineas,
        )));
    }

    public function guardar(RegistrarProduccionDerivado $casoDeUso): void
    {
        $this->faltantes = [];

        $this->validate([
            'codigoLote' => ['nullable', 'string', 'max:100'],
            'observaciones' => ['nullable', 'string'],
            'lineas' => ['required', 'array', 'min:1'],
            'lineas.*.recetaId' => ['required', 'uuid'],
            'lineas.*.cantidadUnidades' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $casoDeUso->ejecutar(
                lineas: $this->lineasValidas(),
                codigoLote: $this->codigoLote !== '' ? $this->codigoLote : Correlativos::loteDeProduccion(now()),
                // Siempre hoy: una producción no se registra con fecha de otro día.
                fechaProduccion: new \DateTimeImmutable('today'),
                responsableId: Auth::id(),
                observaciones: $this->observaciones !== '' ? $this->observaciones : null,
            );
        } catch (StockInsuficienteException $e) {
            // Puede pasar aunque la vista previa haya dicho que alcanzaba: el stock pudo
            // cambiar entre calcularla y confirmar. El mensaje es el mismo bloqueo con el
            // detalle exacto de qué falta (ya sumado entre las recetas que comparten insumo).
            $this->faltantes = array_map(
                fn (FaltanteInsumo $f) => [
                    'insumoId' => $f->insumoId,
                    'nombreInsumo' => $f->nombreInsumo,
                    'unidadAbreviatura' => $f->unidadMedida->abreviatura(),
                    'cantidadNecesaria' => $f->cantidadNecesaria,
                    'cantidadDisponible' => $f->cantidadDisponible,
                    'cantidadFaltante' => $f->cantidadFaltante(),
                ],
                $e->faltantes,
            );

            return;
        } catch (RecetaDuplicadaEnProduccionException $e) {
            $this->addError('lineas', $e->getMessage());

            return;
        }

        $this->mostrarFormulario = false;
        session()->flash('mensaje', 'Producción registrada correctamente.');
    }

    public function anular(string $produccionId, string $detalleId, AnularProduccionDerivado $casoDeUso): void
    {
        try {
            $casoDeUso->ejecutar($produccionId, $detalleId, now()->toImmutable());
        } catch (ProduccionYaAnuladaException|StockProductoInsuficienteParaAnularException $e) {
            $this->addError('anular', $e->getMessage());

            return;
        }

        session()->flash('mensaje', 'Receta anulada: el stock consumido fue repuesto.');
    }

    public function render()
    {
        return view('livewire.produccion-derivados.index', [
            // "historial", no "lineas": ese nombre ya lo usa la propiedad pública $lineas (las
            // filas del formulario) — pasarlo con el mismo nombre acá lo pisaría en la vista.
            'historial' => DetalleProduccionDerivado::query()
                ->join('producciones_derivado', 'producciones_derivado.id', '=', 'detalle_produccion_derivado.produccion_derivado_id')
                ->select('detalle_produccion_derivado.*')
                ->with(['receta', 'produccion.responsable'])
                ->orderByDesc('producciones_derivado.fecha_produccion')
                ->orderByDesc('detalle_produccion_derivado.created_at')
                ->get(),
            'recetas' => Receta::where('activa', true)->orderBy('nombre_producto')->get(),
        ])->layout('layouts.app', ['title' => 'Producción de derivados']);
    }
}
