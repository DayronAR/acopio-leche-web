<div class="space-y-6">
    @if (session('mensaje'))
        <div class="rounded-2xl bg-brand-medium/10 px-4 py-3 text-sm font-medium text-brand-medium">
            {{ session('mensaje') }}
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <select wire:model.live="vista" class="rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
            <option value="">Todos los análisis</option>
            <option value="alertas">Solo alertas (fuera de rango o adulteración)</option>
        </select>
        @if ($puedeRegistrar)
            <x-button type="button" variant="primary" wire:click="nuevo">+ Registrar análisis</x-button>
        @endif
    </div>

    <x-table>
        <x-slot:head>
            <tr>
                <th class="px-4 py-3">Fecha</th>
                <th class="px-4 py-3">Proveedor</th>
                <th class="px-4 py-3">Centro</th>
                <th class="px-4 py-3">Resultado</th>
                <th class="px-4 py-3">Detalle</th>
            </tr>
        </x-slot:head>
        @forelse ($analisis as $item)
            <tr wire:key="analisis-{{ $item->id }}">
                <td class="px-4 py-3 text-brand-text/70">{{ $item->fecha->format('d/m/Y H:i') }}</td>
                <td class="px-4 py-3 font-medium text-brand-text">{{ $item->entrega?->proveedor?->nombre }}</td>
                <td class="px-4 py-3 text-brand-text/70">{{ $item->entrega?->centroAcopio?->nombre }}</td>
                <td class="px-4 py-3">
                    @if ($item->resultado_tipo === 'NORMAL')
                        <x-badge color="success">Normal</x-badge>
                    @else
                        <x-badge color="danger">{{ $item->resultado_tipo === 'ADULTERADA' ? 'Adulterada' : 'Fuera de rango' }}</x-badge>
                    @endif
                </td>
                <td class="px-4 py-3 text-brand-text/70">
                    @if ($item->resultado_tipo === 'NORMAL')
                        {{ collect(['Densidad' => $item->resultado_densidad, 'Grasa' => $item->resultado_grasa, 'Proteína' => $item->resultado_proteina, 'pH' => $item->resultado_ph])->filter(fn ($v) => $v !== null)->map(fn ($v, $k) => "{$k} {$v}")->implode(' · ') ?: 'Valores dentro de rango' }}
                    @elseif ($item->resultado_tipo === 'ADULTERADA')
                        {{ $item->resultado_indicio }}
                    @else
                        {{ $item->resultado_motivo }}: {{ $item->resultado_valor_medido }} (rango {{ $item->resultado_rango_min }}–{{ $item->resultado_rango_max }})
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    <x-empty-state
                        :title="$vista === 'alertas' ? 'Sin alertas de calidad' : 'Sin análisis de calidad todavía'"
                        :description="$vista === 'alertas' ? 'Aquí aparecerán los análisis fuera de rango o con indicios de adulteración.' : 'Aquí aparecerán los análisis registrados desde esta pantalla o desde la app móvil.'"
                    >
                        <x-slot:icon>
                            <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z" />
                                <path d="m9 12 2 2 4-4" />
                            </svg>
                        </x-slot:icon>
                    </x-empty-state>
                </td>
            </tr>
        @endforelse
    </x-table>

    {{ $analisis->links() }}

    @if ($puedeRegistrar)
        <x-modal
            nombre="analisis-formulario"
            :abierto="$mostrarFormulario"
            titulo="Registrar análisis de calidad"
            cerrar="cancelarFormulario"
        >
            <form wire:submit="guardar" id="modal-analisis-formulario-form" class="space-y-4">
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-brand-text">Entrega</label>
                    <select wire:model="entregaId" class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                        <option value="">Elige una entrega sin análisis…</option>
                        @foreach ($entregasAnalizables as $entrega)
                            <option value="{{ $entrega->id }}">
                                {{ $entrega->fecha->format('d/m/Y') }} · {{ $entrega->turno->value }} · {{ $entrega->proveedor?->nombre }} · {{ number_format((float) $entrega->volumen_litros, 1) }} L
                            </option>
                        @endforeach
                    </select>
                    @error('entregaId') <p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p> @enderror
                    @if ($entregasAnalizables->isEmpty())
                        <p class="mt-1.5 text-xs text-brand-text/60">No hay entregas de los últimos 14 días pendientes de análisis.</p>
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <x-input label="Densidad (g/ml)" type="number" step="0.001" wire:model="densidad" placeholder="1.030" :error="$errors->first('densidad')" />
                    <x-input label="Grasa (%)" type="number" step="0.01" wire:model="grasa" placeholder="3.50" :error="$errors->first('grasa')" />
                    <x-input label="Proteína (%)" type="number" step="0.01" wire:model="proteina" placeholder="3.20" :error="$errors->first('proteina')" />
                    <x-input label="Lactosa (%)" type="number" step="0.01" wire:model="lactosa" placeholder="4.60" :error="$errors->first('lactosa')" />
                    <x-input label="Temperatura (°C)" type="number" step="0.1" wire:model="temperatura" placeholder="6.0" :error="$errors->first('temperatura')" />
                    <x-input label="pH" type="number" step="0.01" wire:model="ph" placeholder="6.70" :error="$errors->first('ph')" />
                    <x-input label="Agua añadida (%)" type="number" step="0.01" wire:model="aguaAnadida" placeholder="0" :error="$errors->first('aguaAnadida')" />

                </div>

                <label class="flex items-center gap-2 text-sm text-brand-text">
                    <input type="checkbox" wire:model="firmaProductorPresente" class="rounded border-brand-text/30">
                    Firma del productor presente
                </label>

                <p class="text-xs text-brand-text/60">
                    Llena los valores que tengas (al menos uno). El resultado se calcula con los rangos de
                    calidad vigentes: si un valor está fuera de rango la entrega queda rechazada, y si hay
                    agua añadida se aplica la sanción correspondiente.
                </p>
            </form>

            <x-slot:acciones>
                <x-button type="submit" form="modal-analisis-formulario-form" variant="primary">Registrar</x-button>
                <x-button type="button" variant="secondary" wire:click="cancelarFormulario">Cancelar</x-button>
            </x-slot:acciones>
        </x-modal>
    @endif
</div>
