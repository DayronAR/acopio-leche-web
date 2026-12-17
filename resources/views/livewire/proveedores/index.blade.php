<div class="space-y-6">
    @if (session('mensaje'))
        <div class="rounded-2xl bg-brand-medium/10 px-4 py-3 text-sm font-medium text-brand-medium">
            {{ session('mensaje') }}
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <input
                type="search"
                wire:model.live.debounce.300ms="busqueda"
                placeholder="Buscar por nombre o documento…"
                class="w-full max-w-xs rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40"
            >
            <label class="flex items-center gap-2 text-sm text-brand-text">
                <input type="checkbox" wire:model.live="soloSinUbicacion" class="rounded border-brand-text/30 text-brand-medium focus:ring-brand-medium/40">
                Solo sin ubicación
            </label>
        </div>
        <x-button type="button" variant="primary" wire:click="nuevo">+ Nuevo proveedor</x-button>
    </div>

    <x-table>
        <x-slot:head>
            <tr>
                <th class="px-4 py-3">Nombre</th>
                <th class="px-4 py-3">Documento</th>
                <th class="px-4 py-3">Sector</th>
                <th class="px-4 py-3">Calificación</th>
                <th class="px-4 py-3">Ubicación</th>
                <th class="px-4 py-3">Estado</th>
                <th class="px-4 py-3"></th>
            </tr>
        </x-slot:head>
        @forelse ($proveedores as $proveedor)
            <tr wire:key="proveedor-{{ $proveedor->id }}">
                <td class="px-4 py-3 font-medium text-brand-text">
                    <a href="{{ route('proveedores.ficha', $proveedor->id) }}" wire:navigate class="hover:underline">{{ $proveedor->nombre }}</a>
                </td>
                <td class="px-4 py-3 text-brand-text/70">{{ $proveedor->documento }}</td>
                <td class="px-4 py-3 text-brand-text/70">{{ $proveedor->sector }}</td>
                <td class="px-4 py-3"><x-badge color="neutral">{{ $proveedor->calificacion->value }}</x-badge></td>
                <td class="px-4 py-3">
                    @if ($proveedor->ubicaciones_activas_count > 0)
                        <x-badge color="success">Con ubicación</x-badge>
                    @else
                        <x-badge color="pending">Sin ubicación</x-badge>
                    @endif
                </td>
                <td class="px-4 py-3">
                    <x-badge :color="$proveedor->activo ? 'success' : 'danger'">{{ $proveedor->activo ? 'Activo' : 'Retirado' }}</x-badge>
                </td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                    <button type="button" wire:click="editar('{{ $proveedor->id }}')" class="accion accion-verde"><x-icono nombre="lapiz" clase="size-3.5" />Editar</button>
                    <button
                        type="button"
                        wire:click="cambiarEstado('{{ $proveedor->id }}', {{ $proveedor->activo ? 'false' : 'true' }})"
                        wire:confirm="{{ $proveedor->activo ? '¿Retirar a este proveedor del padrón? Conserva su historial.' : '¿Reactivar a este proveedor?' }}"
                        class="accion accion-neutra ml-1.5"
                    >
                        {{ $proveedor->activo ? 'Retirar' : 'Reactivar' }}
                    </button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7">
                    @if ($busqueda)
                        <x-empty-state
                            title="No se encontraron proveedores"
                            description="Prueba con otro nombre o número de documento, o limpia la búsqueda para ver el padrón completo."
                            actionLabel="Limpiar búsqueda"
                            actionWire="$set('busqueda', '')"
                        >
                            <x-slot:icon>
                                <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="m21 21-4.34-4.34" />
                                    <circle cx="11" cy="11" r="8" />
                                </svg>
                            </x-slot:icon>
                        </x-empty-state>
                    @else
                        <x-empty-state
                            title="Todavía no hay proveedores en el padrón"
                            description="Registra al primer proveedor para empezar a asociarle entregas, calidad y liquidaciones."
                            actionLabel="+ Nuevo proveedor"
                            actionWire="nuevo"
                        >
                            <x-slot:icon>
                                <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                    <path d="M16 3.128a4 4 0 0 1 0 7.744" />
                                    <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                                    <circle cx="9" cy="7" r="4" />
                                </svg>
                            </x-slot:icon>
                        </x-empty-state>
                    @endif
                </td>
            </tr>
        @endforelse
    </x-table>

    {{ $proveedores->links() }}

    <x-modal
        nombre="proveedor-formulario"
        :abierto="$mostrarFormulario"
        :titulo="$proveedorId ? 'Editar proveedor' : 'Nuevo proveedor'"
        tamano="grande"
        cerrar="cancelarFormulario"
    >
        <form wire:submit="guardar" id="modal-proveedor-formulario-form" class="space-y-4">
            <x-input label="Nombre completo" type="text" wire:model="nombre" placeholder="Rosa Quispe Mamani" :error="$errors->first('nombre')" />

            <div class="grid grid-cols-2 gap-4">
                <x-input label="Documento (DNI)" type="text" wire:model="documento" :error="$errors->first('documento')" />
                <x-input label="Teléfono" type="text" wire:model="telefono" :error="$errors->first('telefono')" />
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-medium text-brand-text">Sector</label>
                <select wire:model="sector" class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                    <option value="">Selecciona un sector…</option>
                    @foreach ($sectores as $s)
                        <option value="{{ $s }}">{{ $s }}</option>
                    @endforeach
                </select>
                @error('sector')
                    <p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-2 gap-4">
                <x-input label="Número de vacas" type="number" wire:model="numeroVacas" :error="$errors->first('numeroVacas')" />
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-brand-text">Calificación</label>
                    <select wire:model="calificacion" class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                        @foreach ($calificaciones as $c)
                            <option value="{{ $c->value }}">{{ $c->value }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <label class="flex items-center gap-2 text-sm text-brand-text">
                <input type="checkbox" wire:model="entregaDirectaEnPlanta" class="rounded border-brand-text/30 text-brand-medium focus:ring-brand-medium/40">
                Entrega directamente en planta (no pasa por un acopiador)
            </label>

            <label class="flex items-center gap-2 text-sm text-brand-text">
                <input type="checkbox" wire:model="activo" class="rounded border-brand-text/30 text-brand-medium focus:ring-brand-medium/40">
                Proveedor activo en el padrón
            </label>

            @if ($necesitaUbicacion)
                <div class="space-y-3 rounded-xl border border-brand-light bg-brand-light/30 p-4">
                    <h3 class="text-sm font-semibold text-brand-dark">Ubicación (obligatoria)</h3>
                    <p class="text-xs text-brand-text/60">
                        @if ($proveedorId !== null)
                            Este proveedor todavía no tiene ninguna ubicación registrada — márcala en el mapa para poder guardar los cambios.
                        @else
                            Haz clic en el mapa para marcar dónde está este proveedor.
                        @endif
                    </p>

                    <x-mapa modo="seleccionar" :lat="$latitudInicial" :lng="$longitudInicial" wire-lat="latitudInicial" wire-lng="longitudInicial" alto="240px" />

                    <x-input label="Nombre de la ubicación" type="text" wire:model="nombreUbicacionInicial" placeholder="Ubicación principal" :error="$errors->first('nombreUbicacionInicial')" />
                    <x-input label="Referencia (opcional)" type="text" wire:model="referenciaInicial" placeholder="Cerca al puente, casa de calamina roja…" />

                    <div class="grid grid-cols-2 gap-4">
                        <x-input label="Latitud" type="number" step="0.000001" wire:model="latitudInicial" :error="$errors->first('latitudInicial')" />
                        <x-input label="Longitud" type="number" step="0.000001" wire:model="longitudInicial" :error="$errors->first('longitudInicial')" />
                    </div>
                </div>
            @endif
        </form>

        <x-slot:acciones>
            <x-button type="submit" form="modal-proveedor-formulario-form" variant="primary">Guardar</x-button>
            <x-button type="button" variant="secondary" wire:click="cancelarFormulario">Cancelar</x-button>
        </x-slot:acciones>
    </x-modal>
</div>
