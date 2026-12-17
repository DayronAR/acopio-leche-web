<div class="space-y-6">
    <div class="rounded-2xl border border-dashed border-brand-amber/50 bg-brand-amber/10 px-4 py-3 text-sm text-[#8a5c10]">
        Solo consulta: el registro y la cancelación de entregas se hacen desde la app móvil.
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <input type="date" wire:model.live="fecha" class="rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
        <select wire:model.live="estado" class="rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
            <option value="">Todos los estados</option>
            @foreach ($estados as $e)
                <option value="{{ $e }}">{{ $e }}</option>
            @endforeach
        </select>
    </div>

    <x-table>
        <x-slot:head>
            <tr>
                <th class="px-4 py-3">Fecha</th>
                <th class="px-4 py-3">Proveedor</th>
                <th class="px-4 py-3">Acopiador</th>
                <th class="px-4 py-3">Centro</th>
                <th class="px-4 py-3">Litros</th>
                <th class="px-4 py-3">Estado</th>
            </tr>
        </x-slot:head>
        @forelse ($entregas as $entrega)
            <tr wire:key="entrega-{{ $entrega->id }}">
                <td class="px-4 py-3 text-brand-text/70">{{ $entrega->fecha->format('d/m/Y') }} · {{ $entrega->turno->value }}</td>
                <td class="px-4 py-3 font-medium text-brand-text">{{ $entrega->proveedor?->nombre }}</td>
                <td class="px-4 py-3 text-brand-text/70">{{ $entrega->acopiador?->nombre ?? '—' }}</td>
                <td class="px-4 py-3 text-brand-text/70">{{ $entrega->centroAcopio?->nombre }}</td>
                <td class="px-4 py-3 text-brand-text/70">{{ number_format($entrega->volumen_litros, 1) }} L</td>
                <td class="px-4 py-3">
                    <x-badge :color="match($entrega->estado_tipo) {
                        'Aceptada', 'Liquidada', 'EnTransitoAPlanta' => 'success',
                        'Rechazada' => 'danger',
                        'Cancelada', 'NoRecogida' => 'neutral',
                        default => 'pending',
                    }">
                        {{ $entrega->estado_tipo }}{{ $entrega->estado_motivo_rechazo ? " ({$entrega->estado_motivo_rechazo})" : '' }}
                    </x-badge>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6">
                    <x-empty-state
                        title="No se encontraron entregas"
                        description="Prueba cambiar la fecha o el filtro de estado. Las entregas se registran desde la app móvil de los acopiadores."
                    >
                        <x-slot:icon>
                            <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m21 21-4.34-4.34" />
                                <circle cx="11" cy="11" r="8" />
                            </svg>
                        </x-slot:icon>
                    </x-empty-state>
                </td>
            </tr>
        @endforelse
    </x-table>

    {{ $entregas->links() }}
</div>
