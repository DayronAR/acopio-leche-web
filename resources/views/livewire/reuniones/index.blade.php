<div class="space-y-6">
    @if (session('mensaje'))
        <div class="rounded-2xl bg-brand-medium/10 px-4 py-3 text-sm font-medium text-brand-medium">
            {{ session('mensaje') }}
        </div>
    @endif

    <div class="flex items-center justify-between">
        <p class="text-sm text-brand-text/60">{{ $reuniones->count() }} reunión(es) registradas.</p>
        <x-button type="button" variant="primary" wire:click="nuevo">+ Nueva reunión</x-button>
    </div>

    <x-table>
        <x-slot:head>
            <tr>
                <th class="px-4 py-3">Fecha</th>
                <th class="px-4 py-3">Tipo</th>
                <th class="px-4 py-3">Tema</th>
                <th class="px-4 py-3">Horario</th>
                <th class="px-4 py-3">Lugar</th>
                <th class="px-4 py-3"></th>
            </tr>
        </x-slot:head>
        @forelse ($reuniones as $reunion)
            <tr wire:key="reunion-{{ $reunion->id }}">
                <td class="px-4 py-3 font-medium text-brand-text">{{ $reunion->fecha->format('d/m/Y') }}</td>
                <td class="px-4 py-3"><x-badge color="neutral">{{ $reunion->tipo->etiqueta() }}</x-badge></td>
                <td class="px-4 py-3 text-brand-text/70">{{ $reunion->tema }}</td>
                <td class="px-4 py-3 text-brand-text/70">
                    {{ sprintf('%02d:%02d', intdiv($reunion->hora_inicio_minutos, 60), $reunion->hora_inicio_minutos % 60) }}
                    –
                    {{ sprintf('%02d:%02d', intdiv($reunion->hora_fin_minutos, 60), $reunion->hora_fin_minutos % 60) }}
                </td>
                <td class="px-4 py-3 text-brand-text/70">{{ $reunion->lugar }}</td>
                <td class="px-4 py-3 text-right">
                    <button type="button" wire:click="editar('{{ $reunion->id }}')" class="accion accion-verde"><x-icono nombre="lapiz" clase="size-3.5" />Editar</button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6">
                    <x-empty-state
                        title="Sin reuniones registradas todavía"
                        description="Registra la primera reunión con los proveedores para llevar el historial de temas tratados y asistencia."
                        actionLabel="+ Nueva reunión"
                        actionWire="nuevo"
                    >
                        <x-slot:icon>
                            <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M8 2v3" />
                                <path d="M16 2v3" />
                                <rect x="3" y="3" width="18" height="18" rx="2" />
                                <path d="M3 9h18" />
                            </svg>
                        </x-slot:icon>
                    </x-empty-state>
                </td>
            </tr>
        @endforelse
    </x-table>

    <x-modal
        nombre="reunion-formulario"
        :abierto="$mostrarFormulario"
        :titulo="$reunionId ? 'Editar reunión' : 'Nueva reunión'"
        cerrar="cancelarFormulario"
    >
        <form wire:submit="guardar" id="modal-reunion-formulario-form" class="space-y-4">
            <div>
                <label class="mb-1.5 block text-sm font-medium text-brand-text">Tipo</label>
                <select wire:model="tipo" class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                    @foreach ($tipos as $t)
                        <option value="{{ $t->value }}">{{ $t->etiqueta() }}</option>
                    @endforeach
                </select>
            </div>

            <x-input label="Tema" type="text" wire:model="tema" placeholder="Capacitación en manejo de calidad de leche" :error="$errors->first('tema')" />

            <div class="grid grid-cols-3 gap-4">
                <x-input label="Fecha" type="date" wire:model="fecha" :min="$reunionId ? null : now()->format('Y-m-d')" :error="$errors->first('fecha')" />
                <x-input label="Hora inicio" type="time" wire:model="horaInicio" :error="$errors->first('horaInicio')" />
                <x-input label="Hora fin" type="time" wire:model="horaFin" :error="$errors->first('horaFin')" />
            </div>

            <x-input label="Lugar" type="text" wire:model="lugar" placeholder="Local comunal de Huata Centro" :error="$errors->first('lugar')" />
        </form>

        <x-slot:acciones>
            <x-button type="submit" form="modal-reunion-formulario-form" variant="primary">Guardar</x-button>
            <x-button type="button" variant="secondary" wire:click="cancelarFormulario">Cancelar</x-button>
        </x-slot:acciones>
    </x-modal>
</div>
