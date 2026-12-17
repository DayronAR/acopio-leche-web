<div class="space-y-6">
    <x-card>
        <div class="flex flex-wrap items-end gap-4">
            <div>
                <label class="mb-1.5 block text-sm font-medium text-brand-text">Reporte</label>
                <select wire:model.live="tipo" class="rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                    <option value="entregas">Entregas</option>
                    <option value="liquidaciones">Liquidaciones</option>
                </select>
            </div>

            @if ($tipo === 'entregas')
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-brand-text">Desde</label>
                    <input type="date" wire:model.live="desde" class="rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-brand-text">Hasta</label>
                    <input type="date" wire:model.live="hasta" class="rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                </div>
            @else
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-brand-text">Semana (jueves de inicio)</label>
                    <input type="date" wire:model.live="semanaInicio" class="rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                </div>
            @endif

            <div class="flex gap-2">
                <x-button variant="dark" wire:click="exportarExcel">Exportar Excel</x-button>
                <x-button variant="secondary" wire:click="exportarPdf">Exportar PDF</x-button>
            </div>
        </div>
    </x-card>

    <x-card>
        <h3 class="font-display text-base font-bold text-brand-dark">Vista previa</h3>
        <div class="mt-4">
            @if ($tipo === 'entregas')
                <x-table>
                    <x-slot:head>
                        <tr>
                            <th class="px-4 py-3">Fecha</th>
                            <th class="px-4 py-3">Proveedor</th>
                            <th class="px-4 py-3">Centro</th>
                            <th class="px-4 py-3">Litros</th>
                            <th class="px-4 py-3">Estado</th>
                        </tr>
                    </x-slot:head>
                    @forelse ($vistaPrevia as $entrega)
                        <tr wire:key="prev-{{ $entrega->id }}">
                            <td class="px-4 py-3 text-brand-text/70">{{ $entrega->fecha->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 font-medium text-brand-text">{{ $entrega->proveedor?->nombre }}</td>
                            <td class="px-4 py-3 text-brand-text/70">{{ $entrega->centroAcopio?->nombre }}</td>
                            <td class="px-4 py-3 text-brand-text/70">{{ number_format($entrega->volumen_litros, 1) }} L</td>
                            <td class="px-4 py-3 text-brand-text/70">{{ $entrega->estado_tipo }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-10 text-center text-brand-text/50">Sin entregas en este rango.</td></tr>
                    @endforelse
                </x-table>
            @else
                <x-table>
                    <x-slot:head>
                        <tr>
                            <th class="px-4 py-3">Proveedor</th>
                            <th class="px-4 py-3">Litros</th>
                            <th class="px-4 py-3">Monto final</th>
                            <th class="px-4 py-3">Estado</th>
                        </tr>
                    </x-slot:head>
                    @forelse ($vistaPrevia as $liquidacion)
                        <tr wire:key="prev-{{ $liquidacion->id }}">
                            <td class="px-4 py-3 font-medium text-brand-text">{{ $liquidacion->proveedor?->nombre }}</td>
                            <td class="px-4 py-3 text-brand-text/70">{{ number_format($liquidacion->litros_aceptados, 1) }} L</td>
                            <td class="px-4 py-3 text-brand-text/70">S/ {{ number_format($liquidacion->monto_final, 2) }}</td>
                            <td class="px-4 py-3 text-brand-text/70">{{ $liquidacion->pagos->isNotEmpty() ? 'Pagado' : 'Pendiente' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-10 text-center text-brand-text/50">Sin liquidaciones en esta semana.</td></tr>
                    @endforelse
                </x-table>
            @endif
        </div>
    </x-card>
</div>
