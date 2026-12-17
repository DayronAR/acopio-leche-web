<div class="space-y-6">
    @if (session('mensaje'))
        <div class="rounded-2xl bg-brand-medium/10 px-4 py-3 text-sm font-medium text-brand-medium">
            {{ session('mensaje') }}
        </div>
    @endif

    <div class="flex items-center justify-between">
        <a href="{{ route('insumos.index') }}" wire:navigate class="accion accion-verde"><x-icono nombre="atras" clase="size-3.5" />Volver a insumos</a>
        <div class="flex gap-3">
            <a href="{{ route('insumos.editar', $insumo->id) }}" wire:navigate>
                <x-button variant="secondary">Editar</x-button>
            </a>
            @if ($insumo->origen_ingreso->value === 'ACOPIO')
                <x-button variant="primary" wire:click="prepararIngresoAcopio">Ingreso de acopio</x-button>
            @else
                <a href="{{ route('compras.crear') }}" wire:navigate>
                    <x-button variant="primary">Registrar compra</x-button>
                </a>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card
            label="Stock disponible"
            :value="number_format($insumo->cantidad_disponible, 2)"
            :unit="$insumo->unidad_medida->abreviatura()"
            :color="$insumo->stockBajo() ? 'danger' : 'primary'"
        >
            <x-slot:icon>
                <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 12V8H6a2 2 0 0 1-2-2c0-1.1.9-2 2-2h12v4" /><path d="M4 6v12c0 1.1.9 2 2 2h14v-4" /><path d="M18 12a2 2 0 0 0-2 2c0 1.1.9 2 2 2h4v-4Z" /></svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card label="Precio vigente" :value="'S/ '.number_format($insumo->precio_por_unidad, 2)" color="soft">
            <x-slot:icon>
                <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" x2="12" y1="2" y2="22" /><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" /></svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card label="Stock mínimo de alerta" :value="number_format($insumo->stock_minimo, 2)" :unit="$insumo->unidad_medida->abreviatura()" color="soft">
            <x-slot:icon>
                <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" /><line x1="12" x2="12" y1="9" y2="13" /><line x1="12" x2="12.01" y1="17" y2="17" /></svg>
            </x-slot:icon>
        </x-stat-card>
    </div>

    <div>
        <h2 class="font-display text-base font-bold text-brand-text">{{ $insumo->nombre_insumo }}</h2>
        <p class="text-sm text-brand-text/60">
            <x-badge :color="$insumo->activo ? 'success' : 'neutral'">{{ $insumo->activo ? 'Activo' : 'Inactivo' }}</x-badge>
            <span class="ml-2">Registrado el {{ $insumo->fecha_ingreso->format('d/m/Y') }}</span>
        </p>
    </div>

    <div>
        <h3 class="mb-3 font-display text-sm font-bold text-brand-text">Historial de movimientos</h3>
        <x-table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3">Fecha</th>
                    <th class="px-4 py-3">Tipo</th>
                    <th class="px-4 py-3">Cantidad</th>
                    <th class="px-4 py-3">Precio</th>
                    <th class="px-4 py-3">Referencia</th>
                </tr>
            </x-slot:head>
            @forelse ($movimientos as $movimiento)
                <tr wire:key="movimiento-{{ $movimiento->id }}">
                    <td class="px-4 py-3 text-brand-text/70">{{ $movimiento->fecha->format('d/m/Y') }}</td>
                    <td class="px-4 py-3">
                        @switch($movimiento->tipo)
                            @case('INGRESO')
                                <x-badge color="success">Ingreso</x-badge>
                                @break
                            @case('INGRESO_COMPRA')
                                <x-badge color="success">Compra</x-badge>
                                @break
                            @case('INGRESO_ACOPIO')
                                <x-badge color="success">Ingreso de acopio</x-badge>
                                @break
                            @case('CONSUMO')
                                <x-badge color="danger">Consumo</x-badge>
                                @break
                            @case('REVERSION')
                                <x-badge color="pending">Reversión</x-badge>
                                @break
                            @case('REVERSION_COMPRA')
                                <x-badge color="pending">Reversión de compra</x-badge>
                                @break
                            @case('VENTA')
                                <x-badge color="danger">Venta</x-badge>
                                @break
                            @case('REVERSION_VENTA')
                                <x-badge color="pending">Reversión de venta</x-badge>
                                @break
                            @case('AJUSTE')
                                <x-badge :color="$movimiento->ajuste_es_incremento ? 'success' : 'danger'">Ajuste: {{ $movimiento->tipo_ajuste?->etiqueta() }}</x-badge>
                                @break
                        @endswitch
                    </td>
                    @php
                        $esEntrada = in_array($movimiento->tipo, ['INGRESO', 'INGRESO_COMPRA', 'INGRESO_ACOPIO', 'REVERSION', 'REVERSION_VENTA'], true)
                            || ($movimiento->tipo === 'AJUSTE' && $movimiento->ajuste_es_incremento);
                    @endphp
                    <td class="px-4 py-3 font-medium text-brand-text">
                        {{ $esEntrada ? '+' : '−' }}{{ number_format($movimiento->cantidad, 2) }} {{ $insumo->unidad_medida->abreviatura() }}
                    </td>
                    <td class="px-4 py-3 text-brand-text/70">
                        {{ $movimiento->precio_unitario !== null ? 'S/ '.number_format($movimiento->precio_unitario, 4) : '—' }}
                    </td>
                    <td class="px-4 py-3 text-brand-text/70">
                        @if ($movimiento->tipo === 'INGRESO' || $movimiento->tipo === 'INGRESO_ACOPIO')
                            {{ $movimiento->notas ?? '—' }}
                        @elseif (in_array($movimiento->tipo, ['INGRESO_COMPRA', 'REVERSION_COMPRA'], true))
                            <a href="{{ route('compras.index') }}" wire:navigate class="hover:underline">
                                Comprobante {{ $movimiento->compra?->numero_comprobante }}
                            </a>
                        @elseif ($movimiento->tipo === 'AJUSTE')
                            {{ $movimiento->motivo_ajuste }} — {{ $movimiento->usuarioAjuste?->nombre_completo ?? '—' }}
                        @elseif ($movimiento->detalleProduccion)
                            <a href="{{ route('produccion-derivados.index') }}" wire:navigate class="hover:underline">
                                Lote {{ $movimiento->detalleProduccion->produccion->codigo_lote }} — {{ $movimiento->detalleProduccion->receta?->nombre_producto }}
                            </a>
                            @if ($movimiento->tipo === 'REVERSION')
                                <span class="text-brand-text/40">(receta anulada)</span>
                            @endif
                        @else
                            —
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">
                        <x-empty-state
                            title="Sin movimientos todavía"
                            description="Registra el primer ingreso de este insumo para empezar a controlar su stock."
                            :actionLabel="$insumo->origen_ingreso->value === 'ACOPIO' ? 'Ingreso de acopio' : 'Registrar compra'"
                            :actionWire="$insumo->origen_ingreso->value === 'ACOPIO' ? 'prepararIngresoAcopio' : null"
                            :actionHref="$insumo->origen_ingreso->value === 'ACOPIO' ? null : route('compras.crear')"
                        >
                            <x-slot:icon>
                                <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14" /></svg>
                            </x-slot:icon>
                        </x-empty-state>
                    </td>
                </tr>
            @endforelse
        </x-table>
    </div>

    @include('livewire.insumos-lacteos._modal-ingreso-acopio', ['abierto' => $modalIngresoAcopioAbierto, 'nombreInsumo' => $insumo->nombre_insumo])
</div>
