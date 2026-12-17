<div class="space-y-6">
    @if (session('mensaje'))
        <div class="rounded-2xl bg-brand-medium/10 px-4 py-3 text-sm font-medium text-brand-medium">
            {{ session('mensaje') }}
        </div>
    @endif

    <div class="flex items-center justify-between">
        <p class="text-sm text-brand-text/60">{{ $ventas->count() }} venta(s) registradas.</p>
        <a href="{{ route('ventas.crear') }}" wire:navigate>
            <x-button variant="primary">+ Nueva venta</x-button>
        </a>
    </div>

    <x-table>
        <x-slot:head>
            <tr>
                <th class="px-4 py-3">Comprobante</th>
                <th class="px-4 py-3">Fecha</th>
                <th class="px-4 py-3">Cliente</th>
                <th class="px-4 py-3">Productos</th>
                <th class="px-4 py-3">Total</th>
                <th class="px-4 py-3">Registrada por</th>
                <th class="px-4 py-3">Estado</th>
                <th class="px-4 py-3"></th>
            </tr>
        </x-slot:head>
        @forelse ($ventas as $venta)
            <tr wire:key="venta-{{ $venta->id }}" @class(['opacity-50' => $venta->anulada])>
                <td class="whitespace-nowrap px-4 py-3">
                    <span class="block font-semibold tabular-nums text-brand-text">{{ $venta->serie }}-{{ str_pad((string) $venta->correlativo, 6, '0', STR_PAD_LEFT) }}</span>
                    <span class="block text-xs text-brand-text-secondary">{{ $venta->tipo_comprobante->etiqueta() }}</span>
                </td>
                <td class="whitespace-nowrap px-4 py-3">
                    <span class="block tabular-nums text-brand-text">{{ $venta->fecha->format('d/m/Y') }}</span>
                    <span class="block text-xs text-brand-text-secondary">{{ $venta->fecha->format('H:i') }}</span>
                </td>
                <td class="px-4 py-3">
                    <span class="block font-medium text-brand-text">{{ $venta->nombre_cliente ?? 'Cliente varios' }}</span>
                    @if ($venta->numero_documento_cliente)
                        <span class="block text-xs text-brand-text-secondary">{{ $venta->tipo_documento_cliente->etiqueta() }} {{ $venta->numero_documento_cliente }}</span>
                    @endif
                </td>
                <td class="px-4 py-3 text-brand-text/70">
                    {{ $venta->lineas->map(fn ($l) => "{$l->cantidad} × {$l->productoVenta?->nombre}")->implode(', ') }}
                </td>
                <td class="whitespace-nowrap px-4 py-3 font-semibold tabular-nums text-brand-text">S/ {{ number_format($venta->total, 2) }}</td>
                <td class="px-4 py-3 text-brand-text/70">{{ $venta->usuario?->nombre_completo }}</td>
                <td class="px-4 py-3">
                    <x-badge :color="$venta->anulada ? 'danger' : 'success'">{{ $venta->anulada ? 'Anulada' : 'Vigente' }}</x-badge>
                    @if ($venta->anulada)
                        <p class="mt-1 text-xs text-brand-text/50">{{ $venta->motivo_anulacion }}</p>
                    @endif
                </td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                    <button type="button" wire:click="descargarComprobante('{{ $venta->id }}')" class="accion accion-verde">
                        <x-icono nombre="recibo" clase="size-3.5" />Comprobante
                    </button>
                    @unless ($venta->anulada)
                        <button type="button" wire:click="abrirModalAnular('{{ $venta->id }}')" class="accion accion-roja ml-1.5">
                            <x-icono nombre="prohibido" clase="size-3.5" />Anular
                        </button>
                    @endunless
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8">
                    <x-empty-state
                        title="Sin ventas registradas todavía"
                        description="Registra la primera venta de un producto configurado para llevar el control de stock."
                        actionLabel="+ Nueva venta"
                        :actionHref="route('ventas.crear')"
                    >
                        <x-slot:icon>
                            <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="8" cy="21" r="1" /><circle cx="19" cy="21" r="1" />
                                <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12" />
                            </svg>
                        </x-slot:icon>
                    </x-empty-state>
                </td>
            </tr>
        @endforelse
    </x-table>

    @include('livewire.ventas._modal-anular', ['abierto' => $ventaIdParaAnular !== null])
</div>
