<?php

declare(strict_types=1);

namespace App\Livewire\Recetas;

use App\Application\Recetas\CambiarEstadoReceta;
use App\Application\Recetas\GuardarReceta;
use App\Domain\Enums\CategoriaProductoDerivado;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\Receta;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Listado + modal de crear/editar en la misma pantalla (rediseño a modales, ver conversación,
 * mismo patrón que App\Livewire\Acopiadores\Index). App\Livewire\Recetas\Formulario ya no
 * existe, se fusionó aquí. La Ficha (App\Livewire\Recetas\Ficha) sigue siendo pantalla aparte.
 */
class Index extends Component
{
    public bool $mostrarFormulario = false;

    public ?string $recetaId = null;

    public string $nombreProducto = '';

    public string $categoria = '';

    public string $tiempoPreparacionMinutos = '';

    public string $tiempoProcesoMinutos = '';

    public string $temperaturaConservacion = '';

    /** @var array<int, array{insumoId: string, cantidad: string}> */
    public array $ingredientes = [];

    public string $insumoParaAgregar = '';

    public string $cantidadParaAgregar = '';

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
        $this->reset([
            'recetaId', 'nombreProducto', 'categoria', 'tiempoPreparacionMinutos',
            'tiempoProcesoMinutos', 'temperaturaConservacion', 'ingredientes',
            'insumoParaAgregar', 'cantidadParaAgregar',
        ]);
        $this->resetErrorBag();
        $this->mostrarFormulario = true;
    }

    public function editar(string $recetaId): void
    {
        $modelo = Receta::with('ingredientes')->findOrFail($recetaId);

        $this->resetErrorBag();
        $this->recetaId = $modelo->id;
        $this->nombreProducto = $modelo->nombre_producto;
        $this->categoria = $modelo->categoria->value;
        $this->tiempoPreparacionMinutos = (string) $modelo->tiempo_preparacion_minutos;
        $this->tiempoProcesoMinutos = (string) $modelo->tiempo_proceso_minutos;
        $this->temperaturaConservacion = $modelo->temperatura_conservacion;
        $this->ingredientes = $modelo->ingredientes->map(fn ($i) => [
            'insumoId' => $i->insumo_id,
            'cantidad' => (string) $i->cantidad,
        ])->all();
        $this->insumoParaAgregar = '';
        $this->cantidadParaAgregar = '';
        $this->mostrarFormulario = true;
    }

    public function cancelarFormulario(): void
    {
        $this->mostrarFormulario = false;
    }

    public function agregarIngrediente(): void
    {
        $this->validate([
            'insumoParaAgregar' => ['required', 'uuid'],
            'cantidadParaAgregar' => ['required', 'numeric', 'min:0.0001'],
        ], [], ['insumoParaAgregar' => 'insumo', 'cantidadParaAgregar' => 'cantidad']);

        foreach ($this->ingredientes as $ingrediente) {
            if ($ingrediente['insumoId'] === $this->insumoParaAgregar) {
                $this->addError('insumoParaAgregar', 'Ese insumo ya está en la tabla de ingredientes.');

                return;
            }
        }

        $this->ingredientes[] = ['insumoId' => $this->insumoParaAgregar, 'cantidad' => $this->cantidadParaAgregar];
        $this->insumoParaAgregar = '';
        $this->cantidadParaAgregar = '';
    }

    public function quitarIngrediente(int $indice): void
    {
        unset($this->ingredientes[$indice]);
        $this->ingredientes = array_values($this->ingredientes);
    }

    public function guardar(GuardarReceta $casoDeUso): void
    {
        $this->validate([
            'nombreProducto' => ['required', 'string', 'max:150'],
            'categoria' => ['required', Rule::enum(CategoriaProductoDerivado::class)],
            'tiempoPreparacionMinutos' => ['required', 'integer', 'min:0'],
            'tiempoProcesoMinutos' => ['required', 'integer', 'min:0'],
            'temperaturaConservacion' => ['required', 'string', 'max:100'],
            'ingredientes' => ['required', 'array', 'min:1'],
        ], [
            'ingredientes.required' => 'Agrega al menos un ingrediente a la receta.',
            'ingredientes.min' => 'Agrega al menos un ingrediente a la receta.',
        ]);

        $casoDeUso->ejecutar(
            id: $this->recetaId,
            nombreProducto: $this->nombreProducto,
            categoria: CategoriaProductoDerivado::from($this->categoria),
            tiempoPreparacionMinutos: (int) $this->tiempoPreparacionMinutos,
            tiempoProcesoMinutos: (int) $this->tiempoProcesoMinutos,
            temperaturaConservacion: $this->temperaturaConservacion,
            ingredientes: array_map(
                fn (array $i) => ['insumoId' => $i['insumoId'], 'cantidad' => (float) $i['cantidad']],
                $this->ingredientes,
            ),
        );

        $this->mostrarFormulario = false;
        session()->flash('mensaje', 'Receta guardada correctamente.');
    }

    public function cambiarEstado(string $id, bool $activa, CambiarEstadoReceta $casoDeUso): void
    {
        $casoDeUso->ejecutar($id, $activa);
    }

    public function render()
    {
        return view('livewire.recetas.index', [
            'recetas' => Receta::withCount('ingredientes')->with('productoVenta')->orderBy('nombre_producto')->get(),
            'categorias' => CategoriaProductoDerivado::cases(),
            'insumosDisponibles' => InsumoLacteo::where('activo', true)->orderBy('nombre_insumo')->get(),
            // Incluye insumos inactivos: una receta guardada antes puede referenciar uno que
            // ya se desactivó, y la tabla necesita poder mostrar su nombre igual.
            'insumosPorId' => InsumoLacteo::all()->keyBy('id'),
        ])->layout('layouts.app', ['title' => 'Recetas']);
    }
}
