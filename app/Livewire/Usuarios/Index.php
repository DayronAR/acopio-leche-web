<?php

declare(strict_types=1);

namespace App\Livewire\Usuarios;

use App\Application\Acopiadores\GuardarAcopiador;
use App\Application\Usuarios\ActualizarUsuario;
use App\Application\Usuarios\CrearUsuario;
use App\Application\Usuarios\RestablecerContrasena;
use App\Domain\Enums\RolUsuario;
use App\Domain\Exceptions\NombreUsuarioYaExisteException;
use App\Domain\ValueObjects\Sector;
use App\Domain\ValueObjects\Vehiculo;
use App\Infrastructure\Persistence\Eloquent\Acopiador;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use App\Infrastructure\Persistence\Eloquent\Usuario as UsuarioEloquent;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Listado + modal de crear/editar en la misma pantalla (rediseño a modales, ver conversación,
 * mismo patrón que App\Livewire\Acopiadores\Index). App\Livewire\Usuarios\Crear y
 * App\Livewire\Usuarios\Editar ya no existen, se fusionaron aquí.
 *
 * Caso especial de esta pantalla: crear una cuenta genera una contraseña temporal que solo se
 * muestra UNA vez — no se puede simplemente cerrar el modal como en las demás pantallas, porque
 * el administrador perdería la única oportunidad de copiarla. En vez de inventar un
 * comportamiento nuevo, reutiliza el mismo banner de página que ya existía para "Restablecer
 * contraseña" (<x-credencial-generada>, con su botón "Ya se la entregué, ocultar"): el modal se
 * cierra igual que en cualquier otra pantalla, y el banner aparece debajo del encabezado del
 * listado. La contraseña nunca vive en el modal.
 */
class Index extends Component
{
    /** Valor del selector de ficha que significa «no vincular una existente, crear una nueva». */
    public const string FICHA_NUEVA = 'nueva';

    // Banner de credencial temporal (crear cuenta o restablecer contraseña).
    public ?string $bannerNombreCompleto = null;

    public ?string $bannerNombreUsuario = null;

    public ?string $bannerRolLabel = null;

    public ?string $bannerContrasena = null;

    // Modal crear/editar.
    public bool $mostrarFormulario = false;

    public ?string $usuarioIdEditar = null;

    public string $nombreUsuario = '';

    public string $nombreCompleto = '';

    public string $rol = '';

    /** Ficha de acopiadores a vincular, o self::FICHA_NUEVA para crearla en este mismo paso. */
    public ?string $acopiadorId = null;

    public ?string $proveedorId = null;

    public ?string $fichaCentroAcopioId = null;

    public string $fichaVehiculo = '';

    /** @var array<int, string> */
    public array $fichaSectores = [];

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
            'usuarioIdEditar', 'nombreUsuario', 'nombreCompleto', 'rol',
            'acopiadorId', 'proveedorId', 'fichaCentroAcopioId', 'fichaVehiculo', 'fichaSectores',
        ]);
        $this->resetErrorBag();
        $this->mostrarFormulario = true;
    }

    public function editar(string $usuarioId): void
    {
        $modelo = UsuarioEloquent::findOrFail($usuarioId);

        $this->resetErrorBag();
        $this->usuarioIdEditar = $modelo->id;
        $this->nombreUsuario = $modelo->nombre_usuario;
        $this->nombreCompleto = $modelo->nombre_completo;
        $this->rol = $modelo->rol->value;
        $this->acopiadorId = $modelo->acopiador_id;
        $this->proveedorId = $modelo->proveedor_id;
        $this->fichaCentroAcopioId = null;
        $this->fichaVehiculo = '';
        $this->fichaSectores = [];
        $this->mostrarFormulario = true;
    }

    public function cancelarFormulario(): void
    {
        $this->mostrarFormulario = false;
    }

    public function updatedRol(): void
    {
        $this->reset(['acopiadorId', 'proveedorId', 'fichaCentroAcopioId', 'fichaVehiculo', 'fichaSectores']);
    }

    public function guardar(CrearUsuario $crearUsuario, ActualizarUsuario $actualizarUsuario, GuardarAcopiador $guardarAcopiador): void
    {
        $esAcopiador = $this->rol === RolUsuario::ACOPIADOR->value;
        $creaFicha = $esAcopiador && $this->acopiadorId === self::FICHA_NUEVA;

        $reglas = [
            'nombreUsuario' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9._-]+$/'],
            'nombreCompleto' => ['required', 'string', 'max:150'],
            'rol' => ['required', Rule::enum(RolUsuario::class)],
            'proveedorId' => ['required_if:rol,'.RolUsuario::PRODUCTOR->value, 'nullable', 'uuid'],
        ];

        if ($esAcopiador) {
            $reglas['acopiadorId'] = ['required', 'string'];
        }

        if ($creaFicha) {
            $reglas['fichaCentroAcopioId'] = ['required', 'uuid'];
            $reglas['fichaVehiculo'] = ['required', Rule::in(Vehiculo::TODOS)];
            $reglas['fichaSectores'] = ['required', 'array', 'min:1'];
            $reglas['fichaSectores.*'] = [Rule::in(Sector::TODOS)];
        }

        $this->validate($reglas, [
            'nombreUsuario.regex' => 'El usuario solo puede tener minúsculas, números, puntos, guiones y guiones bajos.',
            'acopiadorId.required' => 'Selecciona la ficha de acopiador o crea una nueva.',
            'proveedorId.required_if' => 'Selecciona el proveedor vinculado a esta cuenta.',
            'fichaCentroAcopioId.required' => 'Selecciona el centro de acopio de la ficha.',
            'fichaVehiculo.required' => 'Selecciona el vehículo del acopiador.',
            'fichaSectores.required' => 'Selecciona al menos un sector.',
        ]);

        $rol = RolUsuario::from($this->rol);

        if ($this->usuarioIdEditar === null) {
            try {
                $resultado = DB::transaction(function () use ($crearUsuario, $guardarAcopiador, $rol, $creaFicha) {
                    $acopiadorId = $rol === RolUsuario::ACOPIADOR ? $this->acopiadorId : null;

                    if ($creaFicha) {
                        $acopiadorId = $guardarAcopiador->ejecutar(
                            id: null,
                            nombre: $this->nombreCompleto,
                            centroAcopioId: (string) $this->fichaCentroAcopioId,
                            vehiculo: $this->fichaVehiculo,
                            sectoresAsignados: array_values($this->fichaSectores),
                        )->id;
                    }

                    return $crearUsuario->ejecutar(
                        nombreUsuario: $this->nombreUsuario,
                        nombreCompleto: $this->nombreCompleto,
                        rol: $rol,
                        acopiadorId: $acopiadorId,
                        proveedorId: $rol === RolUsuario::PRODUCTOR ? $this->proveedorId : null,
                    );
                });
            } catch (NombreUsuarioYaExisteException $e) {
                $this->addError('nombreUsuario', $e->getMessage());

                return;
            }

            $this->mostrarFormulario = false;
            $this->bannerNombreCompleto = $resultado->usuario->nombreCompleto;
            $this->bannerNombreUsuario = $resultado->usuario->nombreUsuario;
            $this->bannerRolLabel = $resultado->usuario->rol->etiqueta();
            $this->bannerContrasena = $resultado->contrasenaTemporal;

            return;
        }

        try {
            DB::transaction(function () use ($actualizarUsuario, $guardarAcopiador, $rol, $creaFicha) {
                $acopiadorId = $this->acopiadorId;

                if ($creaFicha) {
                    $acopiadorId = $guardarAcopiador->ejecutar(
                        id: null,
                        nombre: $this->nombreCompleto,
                        centroAcopioId: (string) $this->fichaCentroAcopioId,
                        vehiculo: $this->fichaVehiculo,
                        sectoresAsignados: array_values($this->fichaSectores),
                    )->id;
                }

                $actualizarUsuario->ejecutar(
                    id: $this->usuarioIdEditar,
                    nombreUsuario: $this->nombreUsuario,
                    nombreCompleto: $this->nombreCompleto,
                    rol: $rol,
                    acopiadorId: $acopiadorId,
                    proveedorId: $this->proveedorId,
                );
            });
        } catch (NombreUsuarioYaExisteException $e) {
            $this->addError('nombreUsuario', $e->getMessage());

            return;
        }

        $this->mostrarFormulario = false;
        session()->flash('mensaje', 'Cuenta actualizada correctamente.');
    }

    public function restablecer(string $usuarioId, RestablecerContrasena $casoDeUso): void
    {
        $resultado = $casoDeUso->ejecutar($usuarioId);

        $this->bannerNombreCompleto = $resultado->usuario->nombreCompleto;
        $this->bannerNombreUsuario = $resultado->usuario->nombreUsuario;
        $this->bannerRolLabel = $resultado->usuario->rol->etiqueta();
        $this->bannerContrasena = $resultado->contrasenaTemporal;
    }

    public function cerrarBanner(): void
    {
        $this->reset(['bannerNombreCompleto', 'bannerNombreUsuario', 'bannerRolLabel', 'bannerContrasena']);
    }

    public function render()
    {
        return view('livewire.usuarios.index', [
            'usuarios' => UsuarioEloquent::with(['acopiador.centroAcopio', 'proveedor'])->orderBy('nombre_completo')->get(),
            'roles' => RolUsuario::cases(),
            'acopiadores' => Acopiador::with('centroAcopio')->orderBy('nombre')->get(),
            'centros' => CentroAcopio::orderBy('nombre')->get(),
            'proveedores' => Proveedor::where('activo', true)->orderBy('nombre')->get(),
            'vehiculos' => Vehiculo::TODOS,
            'sectores' => Sector::TODOS,
        ])->layout('layouts.app', ['title' => 'Usuarios']);
    }
}
