<div class="space-y-6">
    @if (session('mensaje'))
        <div class="rounded-2xl bg-brand-medium/10 px-4 py-3 text-sm font-medium text-brand-medium">
            {{ session('mensaje') }}
        </div>
    @endif
    @if (session('error'))
        <div class="rounded-2xl bg-brand-red/10 px-4 py-3 text-sm font-medium text-brand-red">
            {{ session('error') }}
        </div>
    @endif

    <div class="flex items-center justify-between">
        <p class="text-sm text-brand-text/60">{{ $acopiadores->count() }} acopiador(es) registrados.</p>
        <x-button type="button" variant="primary" wire:click="nuevo">+ Nuevo acopiador</x-button>
    </div>

    <x-table>
        <x-slot:head>
            <tr>
                <th class="px-4 py-3">Nombre</th>
                <th class="px-4 py-3">Centro de acopio</th>
                <th class="px-4 py-3">Vehículo</th>
                <th class="px-4 py-3">Sectores asignados</th>
                <th class="px-4 py-3"></th>
            </tr>
        </x-slot:head>
        @forelse ($acopiadores as $acopiador)
            <tr wire:key="acopiador-{{ $acopiador->id }}">
                <td class="px-4 py-3 font-medium text-brand-text">{{ $acopiador->nombre }}</td>
                <td class="px-4 py-3 text-brand-text/70">{{ $acopiador->centroAcopio?->nombre ?? '—' }}</td>
                <td class="px-4 py-3 text-brand-text/70">{{ $acopiador->vehiculo }}</td>
                <td class="px-4 py-3">
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($acopiador->sectores_asignados ?? [] as $sector)
                            <x-badge color="neutral">{{ $sector }}</x-badge>
                        @endforeach
                    </div>
                </td>
                <td class="whitespace-nowrap px-4 py-3 text-right">
                    <button type="button" wire:click="editar('{{ $acopiador->id }}')" class="accion accion-verde"><x-icono nombre="lapiz" clase="size-3.5" />Editar</button>
                    <button type="button" wire:click="eliminar('{{ $acopiador->id }}')" wire:confirm="¿Eliminar a «{{ $acopiador->nombre }}» y su cuenta de acceso? Esta acción no se puede deshacer." class="accion accion-roja ml-1.5"><x-icono nombre="basura" clase="size-3.5" />Eliminar</button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    <x-empty-state
                        title="Sin acopiadores todavía"
                        description="Registra al personal encargado de recoger la leche en ruta para poder asignarle sectores y vehículo."
                        actionLabel="+ Nuevo acopiador"
                        actionWire="nuevo"
                    >
                        <x-slot:icon>
                            <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
                                <circle cx="12" cy="7" r="4" />
                            </svg>
                        </x-slot:icon>
                    </x-empty-state>
                </td>
            </tr>
        @endforelse
    </x-table>

    <x-modal
        nombre="acopiador-formulario"
        :abierto="$mostrarFormulario"
        :titulo="$acopiadorId ? 'Editar acopiador' : 'Nuevo acopiador'"
        tamano="grande"
        cerrar="cancelarFormulario"
    >
        <form wire:submit="guardar" id="modal-acopiador-formulario-form" class="space-y-4">
            <x-input label="Nombre" type="text" wire:model="nombre" placeholder="Pedro Chambi Quispe" :error="$errors->first('nombre')" />

            <div>
                <label class="mb-1.5 block text-sm font-medium text-brand-text">Centro de acopio</label>
                <select wire:model="centroAcopioId" class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                    <option value="">Selecciona un centro…</option>
                    @foreach ($centros as $centro)
                        <option value="{{ $centro->id }}">{{ $centro->nombre }}</option>
                    @endforeach
                </select>
                @error('centroAcopioId')
                    <p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>
                @enderror
                @if ($centros->isEmpty())
                    <p class="mt-1.5 text-xs text-brand-amber">Aún no hay centros de acopio registrados (se crean en la sección Centros de acopio).</p>
                @endif
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-medium text-brand-text">Vehículo</label>
                <select wire:model="vehiculo" class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                    <option value="">Selecciona un vehículo…</option>
                    @foreach ($vehiculos as $v)
                        <option value="{{ $v }}">{{ $v }}</option>
                    @endforeach
                </select>
                @error('vehiculo')
                    <p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-medium text-brand-text">Sectores asignados</label>
                <div class="flex flex-wrap gap-4">
                    @foreach ($sectores as $sector)
                        <label class="flex items-center gap-2 text-sm text-brand-text">
                            <input type="checkbox" value="{{ $sector }}" wire:model="sectoresAsignados" class="rounded border-brand-text/30 text-brand-medium focus:ring-brand-medium/40">
                            {{ $sector }}
                        </label>
                    @endforeach
                </div>
                @error('sectoresAsignados')
                    <p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-3 rounded-xl border border-brand-light bg-brand-light/30 p-4">
                <h3 class="text-sm font-semibold text-brand-dark">Punto de partida (opcional)</h3>
                <p class="text-xs text-brand-text/60">Haz clic en el mapa para marcar desde dónde inicia su ruta.</p>

                <x-mapa modo="seleccionar" :lat="$puntoPartidaLatitud" :lng="$puntoPartidaLongitud" wire-lat="puntoPartidaLatitud" wire-lng="puntoPartidaLongitud" alto="240px" />

                <div class="grid grid-cols-2 gap-4">
                    <x-input label="Latitud" type="number" step="0.000001" wire:model="puntoPartidaLatitud" :error="$errors->first('puntoPartidaLatitud')" />
                    <x-input label="Longitud" type="number" step="0.000001" wire:model="puntoPartidaLongitud" :error="$errors->first('puntoPartidaLongitud')" />
                </div>
            </div>

        </form>

        <x-slot:acciones>
            <x-button type="submit" form="modal-acopiador-formulario-form" variant="primary">Guardar</x-button>
            <x-button type="button" variant="secondary" wire:click="cancelarFormulario">Cancelar</x-button>
        </x-slot:acciones>
    </x-modal>
</div>
