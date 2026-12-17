<?php

declare(strict_types=1);

namespace App\Livewire\Rutas;

use App\Application\Rutas\CerrarRuta;
use App\Application\Rutas\CerrarRutasVencidas;
use App\Application\Rutas\GuardarRutaAcopio;
use App\Application\Rutas\MoverProveedorEntreRutas;
use App\Domain\Enums\TipoCentroAcopio;
use App\Domain\Exceptions\AcopiadorNoSePuedeCambiarEnRutaIniciadaException;
use App\Domain\Exceptions\AcopiadorYaEnOtraRutaVigenteException;
use App\Domain\Exceptions\ProveedorDuplicadoEnRutaException;
use App\Domain\Exceptions\ProveedorSinUbicacionActivaException;
use App\Domain\Exceptions\ProveedorYaEnOtraRutaVigenteException;
use App\Domain\Exceptions\UbicacionNoPerteneceAlProveedorException;
use App\Domain\Repositories\RutaAcopioRepositorio;
use App\Domain\Repositories\UbicacionProveedorRepositorio;
use App\Infrastructure\Persistence\Eloquent\Acopiador;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio;
use App\Infrastructure\Persistence\Eloquent\ParadaRuta;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use App\Infrastructure\Persistence\Eloquent\RutaAcopio;
use App\Infrastructure\Persistence\Eloquent\UbicacionProveedor;
use Livewire\Component;

/**
 * Listado + modal de crear/ver/editar en la misma pantalla (mismo patrón que
 * App\Livewire\Acopiadores\Index, ver conversación). App\Livewire\Rutas\Formulario ya no existe,
 * se fusionó aquí. "Ver" y "Editar" comparten el mismo modal/formulario — en "Ver"
 * ($modoRuta === 'ver') los campos quedan deshabilitados y se ocultan las acciones que
 * modifican estado (agregar/quitar/reordenar parada, mover a otra ruta, guardar); `guardar` y
 * `moverProveedor` también se cortan server-side por si el cliente fuerza la llamada.
 *
 * El selector de proveedores deshabilita a los que ya están en OTRA ruta EN_CURSO — regla
 * GLOBAL confirmada por el usuario, sin importar fecha ni acopiador —, con la etiqueta "En ruta
 * «X» de Y" — la MISMA consulta (RutaAcopioRepositorio::buscarOcupacionVigente) que usa
 * GuardarRutaAcopio para bloquear de verdad, así nunca hay dos fórmulas que puedan divergir.
 * `agregarParada` también la valida server-side (el <option disabled> del HTML no protege
 * contra un envío forzado).
 */
class Index extends Component
{
    public bool $mostrarFormulario = false;

    /** @var 'crear'|'editar'|'ver' */
    public string $modoRuta = 'crear';

    public ?string $rutaId = null;

    public string $nombre = '';

    public string $acopiadorId = '';

    public string $centroSectorId = '';

    public string $fecha = '';

    /** @var array<int, array{proveedorId: string, ubicacionProveedorId: ?string}> */
    public array $paradas = [];

    public string $proveedorParaAgregar = '';

    public string $ubicacionParaAgregar = '';

    /** @var array<string, string> proveedorId => etiqueta de por qué no se puede agregar */
    public array $ocupados = [];

    public ?string $proveedorParaMoverId = null;

    public string $rutaDestinoId = '';

    public ?string $rutaParaCerrarId = null;

    public string $volumenDescargadoLitros = '';

    public function mount(CerrarRutasVencidas $cerrarVencidas): void
    {
        // Las rutas de días pasados que quedaron abiertas se cierran solas (regla por día).
        $cerrarVencidas->ejecutar(new \DateTimeImmutable('today'));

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
            'rutaId', 'nombre', 'acopiadorId', 'centroSectorId', 'paradas',
            'proveedorParaAgregar', 'ubicacionParaAgregar',
        ]);
        $this->fecha = now()->format('Y-m-d');
        $this->modoRuta = 'crear';
        $this->resetErrorBag();
        $this->mostrarFormulario = true;
    }

    public function ver(string $rutaId): void
    {
        $this->cargarRuta($rutaId);
        $this->modoRuta = 'ver';
        $this->mostrarFormulario = true;
    }

    public function editar(string $rutaId): void
    {
        $this->cargarRuta($rutaId);
        $this->modoRuta = 'editar';
        $this->mostrarFormulario = true;
    }

    private function cargarRuta(string $rutaId): void
    {
        $modelo = RutaAcopio::with('paradas')->findOrFail($rutaId);

        $this->resetErrorBag();
        $this->rutaId = $modelo->id;
        $this->nombre = $modelo->nombre;
        $this->acopiadorId = $modelo->acopiador_id;
        $this->centroSectorId = $modelo->centro_sector_id;
        $this->fecha = $modelo->fecha->format('Y-m-d');
        $this->paradas = $modelo->paradas
            ->sortBy('orden')
            ->map(fn (ParadaRuta $p) => [
                'proveedorId' => $p->proveedor_id,
                'ubicacionProveedorId' => $p->ubicacion_proveedor_id,
            ])
            ->values()
            ->all();
        $this->proveedorParaAgregar = '';
        $this->ubicacionParaAgregar = '';
    }

    public function cancelarFormulario(): void
    {
        $this->mostrarFormulario = false;
    }

    public function updatedProveedorParaAgregar(): void
    {
        $this->ubicacionParaAgregar = '';
    }

    public function agregarParada(RutaAcopioRepositorio $rutas, UbicacionProveedorRepositorio $ubicaciones): void
    {
        if ($this->modoRuta === 'ver') {
            return;
        }

        if ($this->proveedorParaAgregar === '' || $this->yaEstaEnLaLista($this->proveedorParaAgregar)) {
            return;
        }

        $ocupaciones = $rutas->buscarOcupacionVigente(
            [$this->proveedorParaAgregar],
            excluirRutaId: $this->rutaId,
            fecha: $this->fechaElegida(),
        );

        if ($ocupaciones !== []) {
            $o = $ocupaciones[0];
            $this->addError('proveedorParaAgregar', "{$o->nombreProveedor} ya está en la ruta «{$o->nombreRuta}» del acopiador {$o->nombreAcopiador}.");

            return;
        }

        $activas = $ubicaciones->listarActivasPorProveedor($this->proveedorParaAgregar);

        if ($activas === []) {
            $this->addError('proveedorParaAgregar', 'Este proveedor no tiene ninguna ubicación registrada y no se puede agregar a una ruta.');

            return;
        }

        if ($this->ubicacionParaAgregar !== '') {
            $ubicacionElegida = null;
            foreach ($activas as $candidata) {
                if ($candidata->id === $this->ubicacionParaAgregar) {
                    $ubicacionElegida = $candidata;
                    break;
                }
            }
            $ubicacionId = $ubicacionElegida?->id;
        } else {
            $actual = $ubicaciones->buscarActualDeProveedor($this->proveedorParaAgregar);
            $ubicacionId = $actual?->id ?? $activas[0]->id;
        }

        $this->paradas[] = ['proveedorId' => $this->proveedorParaAgregar, 'ubicacionProveedorId' => $ubicacionId];
        $this->proveedorParaAgregar = '';
        $this->ubicacionParaAgregar = '';
    }

    private function yaEstaEnLaLista(string $proveedorId): bool
    {
        foreach ($this->paradas as $parada) {
            if ($parada['proveedorId'] === $proveedorId) {
                return true;
            }
        }

        return false;
    }

    public function quitarParada(int $indice): void
    {
        unset($this->paradas[$indice]);
        $this->paradas = array_values($this->paradas);
    }

    public function subirParada(int $indice): void
    {
        if ($indice === 0) {
            return;
        }

        [$this->paradas[$indice - 1], $this->paradas[$indice]] = [$this->paradas[$indice], $this->paradas[$indice - 1]];
    }

    public function bajarParada(int $indice): void
    {
        if ($indice >= count($this->paradas) - 1) {
            return;
        }

        [$this->paradas[$indice + 1], $this->paradas[$indice]] = [$this->paradas[$indice], $this->paradas[$indice + 1]];
    }

    public function abrirModalMover(string $proveedorId): void
    {
        $this->proveedorParaMoverId = $proveedorId;
        $this->rutaDestinoId = '';
        $this->resetErrorBag();
    }

    public function cancelarMover(): void
    {
        $this->reset(['proveedorParaMoverId', 'rutaDestinoId']);
    }

    public function moverProveedor(MoverProveedorEntreRutas $casoDeUso): void
    {
        if ($this->modoRuta === 'ver') {
            return;
        }

        $this->validate([
            'rutaDestinoId' => ['required', 'uuid'],
        ], [], ['rutaDestinoId' => 'ruta de destino']);

        try {
            $casoDeUso->ejecutar(
                proveedorId: $this->proveedorParaMoverId,
                rutaOrigenId: $this->rutaId,
                rutaDestinoId: $this->rutaDestinoId,
            );
        } catch (ProveedorYaEnOtraRutaVigenteException|ProveedorDuplicadoEnRutaException $e) {
            $this->addError('rutaDestinoId', $e->getMessage());

            return;
        }

        // El proveedor movido ya no pertenece a esta ruta — se retira también del estado local
        // del formulario que sigue abierto, sin necesidad de releer el modelo completo.
        $this->paradas = array_values(array_filter(
            $this->paradas,
            fn (array $p) => $p['proveedorId'] !== $this->proveedorParaMoverId,
        ));

        $this->cancelarMover();
        session()->flash('mensaje', 'Proveedor movido a la otra ruta correctamente.');
    }

    /**
     * Se planifica para hoy o un día siguiente, nunca para atrás. Al editar, si la fecha guardada
     * ya pasó y no se cambió, se deja guardar igual (corregir el nombre de algo de ayer).
     */
    private function reglaFecha(?string $fechaGuardada): array
    {
        return $fechaGuardada !== null && $fechaGuardada === $this->fecha
            ? ['required', 'date']
            : ['required', 'date', 'after_or_equal:today'];
    }

    public function guardar(GuardarRutaAcopio $casoDeUso): void
    {
        if ($this->modoRuta === 'ver') {
            return;
        }

        $this->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'acopiadorId' => ['required', 'uuid'],
            'centroSectorId' => ['required', 'uuid'],
            'fecha' => $this->reglaFecha($this->rutaId ? RutaAcopio::find($this->rutaId)?->fecha?->format('Y-m-d') : null),
            'paradas' => ['required', 'array', 'min:1'],
        ], [
            'paradas.required' => 'Agrega al menos un proveedor a la ruta.',
            'fecha.after_or_equal' => 'La ruta es para hoy o un día siguiente, no para una fecha pasada.',
        ], [
            'nombre' => 'nombre de la ruta',
            'acopiadorId' => 'acopiador',
            'centroSectorId' => 'centro de sector',
        ]);

        try {
            $casoDeUso->ejecutar(
                id: $this->rutaId,
                nombre: $this->nombre,
                acopiadorId: $this->acopiadorId,
                centroSectorId: $this->centroSectorId,
                fecha: new \DateTimeImmutable($this->fecha),
                paradasEnOrden: $this->paradas,
            );
        } catch (AcopiadorYaEnOtraRutaVigenteException|AcopiadorNoSePuedeCambiarEnRutaIniciadaException $e) {
            $this->addError('acopiadorId', $e->getMessage());

            return;
        } catch (ProveedorDuplicadoEnRutaException|ProveedorYaEnOtraRutaVigenteException|ProveedorSinUbicacionActivaException|UbicacionNoPerteneceAlProveedorException $e) {
            $this->addError('paradas', $e->getMessage());

            return;
        }

        $this->mostrarFormulario = false;
        session()->flash('mensaje', 'Ruta guardada correctamente.');
    }

    public function prepararCierre(string $rutaId): void
    {
        $this->rutaParaCerrarId = $rutaId;
        $this->volumenDescargadoLitros = '';
    }

    public function cancelarCierre(): void
    {
        $this->reset(['rutaParaCerrarId', 'volumenDescargadoLitros']);
    }

    public function cerrarRuta(CerrarRuta $casoDeUso): void
    {
        $this->validate([
            'volumenDescargadoLitros' => ['required', 'numeric', 'min:0'],
        ]);

        $casoDeUso->ejecutar(
            rutaId: $this->rutaParaCerrarId,
            volumenDescargadoLitros: (float) $this->volumenDescargadoLitros,
            fechaHoraCierre: new \DateTimeImmutable('now'),
        );

        $this->reset(['rutaParaCerrarId', 'volumenDescargadoLitros']);
        session()->flash('mensaje', 'Ruta cerrada correctamente.');
    }

    /** Fecha del formulario, o null si todavía no es válida (el selector se arma igual). */
    private function fechaElegida(): ?\DateTimeImmutable
    {
        try {
            return $this->fecha !== '' ? new \DateTimeImmutable($this->fecha) : null;
        } catch (\Exception) {
            return null;
        }
    }

    public function render(RutaAcopioRepositorio $rutas, UbicacionProveedorRepositorio $ubicaciones)
    {
        // Regla confirmada por el usuario: un acopiador solo puede tener una ruta EN_CURSO a la
        // vez. El acopiador de la ruta que se está creando/editando/viendo siempre se conserva
        // en la lista (aunque esté ocupado en OTRA ruta) para que no desaparezca del selector al
        // editar/ver una ruta ya guardada — la exclusión real la hace GuardarRutaAcopio al
        // guardar, esto es solo para que el selector no oculte información.
        $acopiadores = Acopiador::orderBy('nombre')->get();
        $acopiadorIdsOcupados = $rutas->buscarAcopiadorIdsConRutaVigente(excluirRutaId: $this->rutaId, fecha: $this->fechaElegida());
        $hayAcopiadorDisponible = $acopiadores->contains(
            fn (Acopiador $a) => ! isset($acopiadorIdsOcupados[$a->id]) || $a->id === $this->acopiadorId
        );

        $proveedores = Proveedor::where('activo', true)->orderBy('nombre')->get()->keyBy('id');

        $ocupaciones = $proveedores->isNotEmpty()
            ? $rutas->buscarOcupacionVigente($proveedores->keys()->all(), excluirRutaId: $this->rutaId, fecha: $this->fechaElegida())
            : [];

        $this->ocupados = [];
        foreach ($ocupaciones as $o) {
            $this->ocupados[$o->proveedorId] = "En ruta «{$o->nombreRuta}» de {$o->nombreAcopiador}";
        }

        $proveedoresConUbicacion = $proveedores->isNotEmpty()
            ? UbicacionProveedor::whereIn('proveedor_id', $proveedores->keys())->where('activa', true)->pluck('proveedor_id')->unique()->all()
            : [];
        $sinUbicacion = $proveedores->keys()->diff($proveedoresConUbicacion)->all();

        $activasDelSeleccionado = $this->proveedorParaAgregar !== ''
            ? $ubicaciones->listarActivasPorProveedor($this->proveedorParaAgregar)
            : [];

        $ubicacionIds = array_filter(array_column($this->paradas, 'ubicacionProveedorId'));
        $ubicacionesDePartadas = $ubicacionIds !== []
            ? UbicacionProveedor::whereIn('id', $ubicacionIds)->get()->keyBy('id')
            : collect();

        $puntosMapa = [];
        foreach (array_values($this->paradas) as $indice => $parada) {
            $ubicacion = $ubicacionesDePartadas->get($parada['ubicacionProveedorId']);
            if ($ubicacion === null) {
                continue;
            }
            $puntosMapa[] = [
                'orden' => $indice + 1,
                'etiqueta' => $proveedores->get($parada['proveedorId'])?->nombre ?? '',
                'lat' => (float) $ubicacion->latitud,
                'lng' => (float) $ubicacion->longitud,
            ];
        }

        return view('livewire.rutas.index', [
            'rutas' => RutaAcopio::with(['acopiador', 'centroSector', 'paradas'])
                ->orderBy('fecha', 'desc')
                ->get(),
            'acopiadores' => $acopiadores,
            'acopiadorIdsOcupados' => $acopiadorIdsOcupados,
            'hayAcopiadorDisponible' => $hayAcopiadorDisponible,
            'centrosSector' => CentroAcopio::where('tipo_centro', TipoCentroAcopio::CENTRO_SECTOR)->orderBy('nombre')->get(),
            'proveedores' => $proveedores,
            'sinUbicacion' => $sinUbicacion,
            'activasDelSeleccionado' => $activasDelSeleccionado,
            'ubicacionesDePartadas' => $ubicacionesDePartadas,
            'puntosMapa' => $puntosMapa,
            'rutasDestinoDisponibles' => $this->rutaId === null ? collect() : RutaAcopio::where('id', '!=', $this->rutaId)
                ->where('estado', 'EN_CURSO')
                ->orderBy('fecha', 'desc')
                ->get(),
        ])->layout('layouts.app', ['title' => 'Rutas']);
    }
}
