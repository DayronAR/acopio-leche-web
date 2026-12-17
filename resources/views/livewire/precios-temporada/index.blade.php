<div class="space-y-6">
    @if (session('mensaje'))
        <div class="rounded-2xl bg-brand-medium/10 px-4 py-3 text-sm font-medium text-brand-medium">
            {{ session('mensaje') }}
        </div>
    @endif

    <div class="flex items-center justify-between">
        <p class="text-sm text-brand-text/60">{{ $precios->count() }} temporada(s) registradas.</p>
        <x-button type="button" variant="primary" wire:click="nuevo">+ Nueva temporada</x-button>
    </div>

    <x-table>
        <x-slot:head>
            <tr>
                <th class="px-4 py-3">Temporada</th>
                <th class="px-4 py-3">Desde</th>
                <th class="px-4 py-3">Hasta</th>
                <th class="px-4 py-3">Precio / litro</th>
                <th class="px-4 py-3"></th>
            </tr>
        </x-slot:head>
        @forelse ($precios as $precio)
            <tr wire:key="precio-{{ $precio->id }}">
                <td class="px-4 py-3 font-medium text-brand-text">{{ $precio->nombre_temporada }}</td>
                <td class="px-4 py-3 text-brand-text/70">{{ $precio->fecha_inicio->format('d/m/Y') }}</td>
                <td class="px-4 py-3 text-brand-text/70">{{ $precio->fecha_fin->format('d/m/Y') }}</td>
                <td class="px-4 py-3 font-display font-bold text-brand-dark">S/ {{ number_format($precio->precio_por_litro, 3) }}</td>
                <td class="px-4 py-3 text-right">
                    <button type="button" wire:click="editar('{{ $precio->id }}')" class="accion accion-verde"><x-icono nombre="lapiz" clase="size-3.5" />Editar</button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    <x-empty-state
                        title="Sin precios de temporada todavía"
                        description="Registra el precio por litro vigente para que las liquidaciones semanales se calculen automáticamente."
                        actionLabel="+ Nueva temporada"
                        actionWire="nuevo"
                    >
                        <x-slot:icon>
                            <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="12" x2="12" y1="2" y2="22" />
                                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />
                            </svg>
                        </x-slot:icon>
                    </x-empty-state>
                </td>
            </tr>
        @endforelse
    </x-table>

    <x-modal
        nombre="precio-formulario"
        :abierto="$mostrarFormulario"
        :titulo="$precioId ? 'Editar precio de temporada' : 'Nuevo precio de temporada'"
        cerrar="cancelarFormulario"
    >
        <form wire:submit="guardar" id="modal-precio-formulario-form" class="space-y-4">
            <x-input label="Nombre de la temporada" type="text" wire:model="nombreTemporada" placeholder="Temporada de estiaje 2026" :error="$errors->first('nombreTemporada')" />

            <div class="grid grid-cols-2 gap-4">
                <x-input label="Desde" type="date" wire:model="fechaInicio" :error="$errors->first('fechaInicio')" />
                <x-input label="Hasta" type="date" wire:model="fechaFin" :error="$errors->first('fechaFin')" />
            </div>

            <x-input label="Precio por litro (S/)" type="number" step="0.001" wire:model="precioPorLitro" placeholder="1.70" :error="$errors->first('precioPorLitro')" />
        </form>

        <x-slot:acciones>
            <x-button type="submit" form="modal-precio-formulario-form" variant="primary">Guardar</x-button>
            <x-button type="button" variant="secondary" wire:click="cancelarFormulario">Cancelar</x-button>
        </x-slot:acciones>
    </x-modal>
</div>
