<div class="space-y-6">
    @if (session('mensaje'))
        <div class="rounded-2xl bg-brand-medium/10 px-4 py-3 text-sm font-medium text-brand-medium">
            {{ session('mensaje') }}
        </div>
    @endif

    <div class="flex items-center justify-between">
        <p class="text-sm text-brand-text/60">{{ $centros->count() }} centro(s) registrados.</p>
        <x-button type="button" variant="primary" wire:click="nuevo">+ Nuevo centro</x-button>
    </div>

    <x-table>
        <x-slot:head>
            <tr>
                <th class="px-4 py-3">Nombre</th>
                <th class="px-4 py-3">Tipo</th>
                <th class="px-4 py-3">Ubicación</th>
                <th class="px-4 py-3">Capacidad / día</th>
                <th class="px-4 py-3">Estado</th>
                <th class="px-4 py-3"></th>
            </tr>
        </x-slot:head>
        @forelse ($centros as $centro)
            <tr wire:key="centro-{{ $centro->id }}">
                <td class="px-4 py-3 font-medium text-brand-text">{{ $centro->nombre }}</td>
                <td class="px-4 py-3 text-brand-text/70">{{ $centro->tipo_centro->etiqueta() }}</td>
                <td class="px-4 py-3 text-brand-text/70">{{ $centro->ubicacion }}</td>
                <td class="px-4 py-3 text-brand-text/70">{{ number_format($centro->capacidad_litros_dia, 0) }} L</td>
                <td class="px-4 py-3">
                    <x-badge :color="$centro->activo ? 'success' : 'neutral'">{{ $centro->activo ? 'Activo' : 'Inactivo' }}</x-badge>
                </td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                    <button type="button" wire:click="editar('{{ $centro->id }}')" class="accion accion-verde"><x-icono nombre="lapiz" clase="size-3.5" />Editar</button>
                    <button
                        type="button"
                        wire:click="cambiarEstado('{{ $centro->id }}', {{ $centro->activo ? 'false' : 'true' }})"
                        wire:confirm="{{ $centro->activo ? '¿Desactivar este centro de acopio?' : '¿Reactivar este centro de acopio?' }}"
                        class="accion accion-neutra ml-1.5"
                    >
                        {{ $centro->activo ? 'Desactivar' : 'Reactivar' }}
                    </button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6">
                    <x-empty-state
                        title="Sin centros de acopio todavía"
                        description="Registra el primer centro de acopio para poder asignarle proveedores, rutas y entregas."
                        actionLabel="+ Nuevo centro"
                        actionWire="nuevo"
                    >
                        <x-slot:icon>
                            <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0" />
                                <circle cx="12" cy="10" r="3" />
                            </svg>
                        </x-slot:icon>
                    </x-empty-state>
                </td>
            </tr>
        @endforelse
    </x-table>

    <x-modal
        nombre="centro-formulario"
        :abierto="$mostrarFormulario"
        :titulo="$centroId ? 'Editar centro de acopio' : 'Nuevo centro de acopio'"
        tamano="grande"
        cerrar="cancelarFormulario"
    >
        <form wire:submit="guardar" id="modal-centro-formulario-form" class="space-y-4">
            <x-input label="Nombre" type="text" wire:model="nombre" placeholder="Huata Centro" :error="$errors->first('nombre')" />
            <x-input label="Ubicación" type="text" wire:model="ubicacion" placeholder="Distrito de Huata, Puno" :error="$errors->first('ubicacion')" />

            <div class="grid grid-cols-2 gap-4">
                <x-input label="Capacidad litros / día" type="number" step="0.01" wire:model="capacidadLitrosDia" :error="$errors->first('capacidadLitrosDia')" />
                <x-input label="Capacidad del tanque (L)" type="number" step="0.01" wire:model="capacidadTanqueLitros" :error="$errors->first('capacidadTanqueLitros')" />
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-medium text-brand-text">Tipo de centro</label>
                <select wire:model="tipoCentro" class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                    @foreach ($tipos as $tipo)
                        <option value="{{ $tipo->value }}">{{ $tipo->etiqueta() }}</option>
                    @endforeach
                </select>
            </div>

            <label class="flex items-center gap-2 text-sm text-brand-text">
                <input type="checkbox" wire:model="activo" class="rounded border-brand-text/30 text-brand-medium focus:ring-brand-medium/40">
                Centro activo
            </label>

            <div class="space-y-3 rounded-xl border border-brand-light bg-brand-light/30 p-4">
                <h3 class="text-sm font-semibold text-brand-dark">Coordenadas (opcional)</h3>
                <p class="text-xs text-brand-text/60">Haz clic en el mapa para marcar la ubicación exacta del centro.</p>

                <x-mapa modo="seleccionar" :lat="$latitud" :lng="$longitud" wire-lat="latitud" wire-lng="longitud" alto="240px" />

                <div class="grid grid-cols-2 gap-4">
                    <x-input label="Latitud" type="number" step="0.000001" wire:model="latitud" :error="$errors->first('latitud')" />
                    <x-input label="Longitud" type="number" step="0.000001" wire:model="longitud" :error="$errors->first('longitud')" />
                </div>
            </div>
        </form>

        <x-slot:acciones>
            <x-button type="submit" form="modal-centro-formulario-form" variant="primary">Guardar</x-button>
            <x-button type="button" variant="secondary" wire:click="cancelarFormulario">Cancelar</x-button>
        </x-slot:acciones>
    </x-modal>
</div>
