<?php

declare(strict_types=1);

namespace App\Livewire\Proveedores;

use App\Application\Proveedores\CambiarEstadoProveedor;
use App\Application\Proveedores\GuardarProveedor;
use App\Domain\Enums\CalificacionProveedor;
use App\Domain\Repositories\UbicacionProveedorRepositorio;
use App\Domain\ValueObjects\Sector;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Listado + modal de crear/editar en la misma pantalla (rediseño a modales, ver conversación,
 * mismo patrón que App\Livewire\Acopiadores\Index). App\Livewire\Proveedores\Formulario ya no
 * existe, se fusionó aquí. La Ficha (App\Livewire\Proveedores\Ficha) sigue siendo pantalla
 * aparte — no se tocó.
 */
class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $busqueda = '';

    #[Url]
    public bool $soloSinUbicacion = false;

    // Modal crear/editar.
    public bool $mostrarFormulario = false;

    public ?string $proveedorId = null;

    public string $nombre = '';

    public string $documento = '';

    public string $telefono = '';

    public string $sector = '';

    public bool $entregaDirectaEnPlanta = false;

    public string $numeroVacas = '0';

    public string $calificacion = CalificacionProveedor::A->value;

    public bool $activo = true;

    public string $nombreUbicacionInicial = 'Ubicación principal';

    public ?float $latitudInicial = null;

    public ?float $longitudInicial = null;

    public string $referenciaInicial = '';

    /** EXTENSIÓN PROPUESTA (Fase 3): true al crear, o al editar un proveedor que aún no tiene ninguna ubicación activa. */
    public bool $necesitaUbicacion = true;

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

    public function updatingBusqueda(): void
    {
        $this->resetPage();
    }

    public function nuevo(): void
    {
        $this->reset([
            'proveedorId', 'nombre', 'documento', 'telefono', 'sector', 'entregaDirectaEnPlanta',
            'numeroVacas', 'nombreUbicacionInicial', 'latitudInicial', 'longitudInicial', 'referenciaInicial',
        ]);
        $this->calificacion = CalificacionProveedor::A->value;
        $this->activo = true;
        $this->nombreUbicacionInicial = 'Ubicación principal';
        $this->necesitaUbicacion = true;
        $this->resetErrorBag();
        $this->mostrarFormulario = true;
    }

    public function editar(string $proveedorId): void
    {
        $modelo = Proveedor::findOrFail($proveedorId);

        $this->resetErrorBag();
        $this->proveedorId = $modelo->id;
        $this->nombre = $modelo->nombre;
        $this->documento = $modelo->documento;
        $this->telefono = $modelo->telefono;
        $this->sector = $modelo->sector;
        $this->entregaDirectaEnPlanta = $modelo->entrega_directa_en_planta;
        $this->numeroVacas = (string) $modelo->numero_vacas;
        $this->calificacion = $modelo->calificacion->value;
        $this->activo = $modelo->activo;
        $this->nombreUbicacionInicial = 'Ubicación principal';
        $this->latitudInicial = null;
        $this->longitudInicial = null;
        $this->referenciaInicial = '';
        $this->necesitaUbicacion = app(UbicacionProveedorRepositorio::class)->listarActivasPorProveedor($modelo->id) === [];
        $this->mostrarFormulario = true;
    }

    public function cancelarFormulario(): void
    {
        $this->mostrarFormulario = false;
    }

    public function guardar(GuardarProveedor $casoDeUso): void
    {
        $reglas = [
            'nombre' => ['required', 'string', 'max:150'],
            'documento' => ['required', 'string', 'max:20'],
            'telefono' => ['required', 'string', 'max:20'],
            'sector' => ['required', Rule::in(Sector::TODOS)],
            'numeroVacas' => ['required', 'integer', 'min:0'],
            'calificacion' => ['required', Rule::enum(CalificacionProveedor::class)],
        ];

        // EXTENSIÓN PROPUESTA (Fase 3): ubicación obligatoria al crear, y también al editar un
        // proveedor que hoy no tiene ninguna ubicación activa registrada.
        if ($this->necesitaUbicacion) {
            $reglas['nombreUbicacionInicial'] = ['required', 'string', 'max:150'];
            $reglas['latitudInicial'] = ['required', 'numeric', 'between:-90,90'];
            $reglas['longitudInicial'] = ['required', 'numeric', 'between:-180,180'];
        }

        $this->validate($reglas, [
            'latitudInicial.required' => 'Marca la ubicación del proveedor en el mapa.',
            'longitudInicial.required' => 'Marca la ubicación del proveedor en el mapa.',
        ]);

        $casoDeUso->ejecutar(
            id: $this->proveedorId,
            nombre: $this->nombre,
            documento: $this->documento,
            telefono: $this->telefono,
            sector: $this->sector,
            entregaDirectaEnPlanta: $this->entregaDirectaEnPlanta,
            numeroVacas: (int) $this->numeroVacas,
            calificacion: CalificacionProveedor::from($this->calificacion),
            activo: $this->activo,
            nombreUbicacionInicial: $this->necesitaUbicacion ? $this->nombreUbicacionInicial : null,
            latitudInicial: $this->necesitaUbicacion ? $this->latitudInicial : null,
            longitudInicial: $this->necesitaUbicacion ? $this->longitudInicial : null,
            referenciaInicial: $this->necesitaUbicacion && $this->referenciaInicial !== '' ? $this->referenciaInicial : null,
        );

        $this->mostrarFormulario = false;
        session()->flash('mensaje', 'Proveedor guardado correctamente.');
    }

    public function cambiarEstado(string $id, bool $activo, CambiarEstadoProveedor $casoDeUso): void
    {
        $casoDeUso->ejecutar($id, $activo);
    }

    public function render()
    {
        $proveedores = Proveedor::query()
            ->withCount(['ubicaciones as ubicaciones_activas_count' => fn ($q) => $q->where('activa', true)])
            ->when($this->busqueda !== '', function ($query) {
                $query->where(function ($q) {
                    $q->where('nombre', 'like', "%{$this->busqueda}%")
                        ->orWhere('documento', 'like', "%{$this->busqueda}%");
                });
            })
            ->when($this->soloSinUbicacion, fn ($query) => $query->having('ubicaciones_activas_count', '=', 0))
            ->orderBy('nombre')
            ->paginate(15);

        return view('livewire.proveedores.index', [
            'proveedores' => $proveedores,
            'sectores' => Sector::TODOS,
            'calificaciones' => CalificacionProveedor::cases(),
        ])->layout('layouts.app', ['title' => 'Proveedores']);
    }
}
