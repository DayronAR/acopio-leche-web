<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="font-display text-xl font-bold text-brand-dark">Kardex valorizado</h1>
        <a href="{{ route('inventario.index') }}" wire:navigate class="accion accion-verde"><x-icono nombre="atras" clase="size-3.5" />Volver a stock</a>
    </div>

    <x-card>
        <div class="flex flex-wrap items-end gap-4">
            <div class="min-w-64">
                <label class="mb-1.5 block text-sm font-medium text-brand-text">Insumo o producto</label>
                <select wire:model.live="articulo" class="w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                    <option value="">Elige uno…</option>
                    <optgroup label="Insumos">
                        @foreach ($insumos as $insumo)
                            <option value="insumo:{{ $insumo->id }}">{{ $insumo->nombre_insumo }}</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="Productos de venta">
                        @foreach ($productos as $producto)
                            <option value="producto:{{ $producto->id }}">{{ $producto->nombre }}</option>
                        @endforeach
                    </optgroup>
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-brand-text">Desde</label>
                <input type="date" wire:model.live="desde" class="rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-brand-text">Hasta</label>
                <input type="date" wire:model.live="hasta" class="rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
            </div>
        </div>
        <p class="mt-3 text-xs text-brand-text/60">Método: costo promedio ponderado. Las salidas se valorizan al costo promedio del momento; las anulaciones vuelven al costo del movimiento que deshacen.</p>
    </x-card>

    @if ($kardex === null)
        <x-card>
            <p class="py-6 text-center text-sm text-brand-text/60">Elige un insumo o un producto para ver su kardex.</p>
        </x-card>
    @else
        @if ($descuadre !== null)
            <div class="rounded-2xl bg-brand-red/10 px-4 py-3 text-sm font-medium text-brand-red">
                El saldo del kardex ({{ number_format($kardex->saldoFinalCantidad, 2) }} {{ $unidad }}) no coincide con el stock registrado ({{ number_format($descuadre, 2) }} {{ $unidad }}): hay movimientos de stock sin registrar. Revísalo con un ajuste de inventario.
            </div>
        @endif

        <x-table>
            <x-slot:head>
                <tr>
                    <th class="px-3 py-2" rowspan="2">Fecha</th>
                    <th class="px-3 py-2" rowspan="2">Concepto</th>
                    <th class="border-l border-brand-text/10 px-3 py-2 text-center" colspan="3">Entradas</th>
                    <th class="border-l border-brand-text/10 px-3 py-2 text-center" colspan="3">Salidas</th>
                    <th class="border-l border-brand-text/10 px-3 py-2 text-center" colspan="3">Saldo</th>
                </tr>
                <tr>
                    @foreach (['Entradas', 'Salidas', 'Saldo'] as $grupo)
                        <th class="border-l border-brand-text/10 px-3 py-2 text-right">Cant.</th>
                        <th class="px-3 py-2 text-right">C. unit.</th>
                        <th class="px-3 py-2 text-right">Total</th>
                    @endforeach
                </tr>
            </x-slot:head>
            <tr class="bg-brand-text/5">
                <td class="px-3 py-2 text-brand-text/70">{{ $desde ? \Illuminate\Support\Carbon::parse($desde)->format('d/m/Y') : '' }}</td>
                <td class="px-3 py-2 font-medium text-brand-text" colspan="7">Saldo inicial · {{ $nombre }}</td>
                <td class="border-l border-brand-text/10 px-3 py-2 text-right">{{ number_format($kardex->saldoInicialCantidad, 2) }}</td>
                <td class="px-3 py-2 text-right">{{ number_format($kardex->saldoInicialCostoUnitario, 4) }}</td>
                <td class="px-3 py-2 text-right">{{ number_format($kardex->saldoInicialTotal, 2) }}</td>
            </tr>
            @forelse ($kardex->lineas as $i => $linea)
                <tr wire:key="kardex-{{ $i }}">
                    <td class="px-3 py-2 text-brand-text/70">{{ $linea->fecha->format('d/m/Y H:i') }}</td>
                    <td class="px-3 py-2">
                        <span class="font-medium text-brand-text">{{ $linea->concepto }}</span>
                        @if ($linea->referencia)
                            <span class="block text-xs text-brand-text/50">{{ $linea->referencia }}</span>
                        @endif
                    </td>
                    <td class="border-l border-brand-text/10 px-3 py-2 text-right text-brand-medium">{{ $linea->entradaCantidad > 0 ? number_format($linea->entradaCantidad, 2) : '' }}</td>
                    <td class="px-3 py-2 text-right text-brand-text/70">{{ $linea->entradaCantidad > 0 ? number_format($linea->entradaCostoUnitario, 4) : '' }}</td>
                    <td class="px-3 py-2 text-right text-brand-text/70">{{ $linea->entradaCantidad > 0 ? number_format($linea->entradaTotal, 2) : '' }}</td>
                    <td class="border-l border-brand-text/10 px-3 py-2 text-right text-brand-red">{{ $linea->salidaCantidad > 0 ? number_format($linea->salidaCantidad, 2) : '' }}</td>
                    <td class="px-3 py-2 text-right text-brand-text/70">{{ $linea->salidaCantidad > 0 ? number_format($linea->salidaCostoUnitario, 4) : '' }}</td>
                    <td class="px-3 py-2 text-right text-brand-text/70">{{ $linea->salidaCantidad > 0 ? number_format($linea->salidaTotal, 2) : '' }}</td>
                    <td class="border-l border-brand-text/10 px-3 py-2 text-right font-medium text-brand-text">{{ number_format($linea->saldoCantidad, 2) }}</td>
                    <td class="px-3 py-2 text-right text-brand-text/70">{{ number_format($linea->saldoCostoUnitario, 4) }}</td>
                    <td class="px-3 py-2 text-right font-medium text-brand-text">{{ number_format($linea->saldoTotal, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="11" class="px-4 py-8 text-center text-brand-text/50">Sin movimientos en este rango.</td></tr>
            @endforelse
            <tr class="bg-brand-text/5 font-semibold">
                <td class="px-3 py-2" colspan="2">Totales del rango</td>
                <td class="border-l border-brand-text/10 px-3 py-2 text-right">{{ number_format($kardex->totalEntradasCantidad, 2) }}</td>
                <td class="px-3 py-2"></td>
                <td class="px-3 py-2 text-right">{{ number_format($kardex->totalEntradas, 2) }}</td>
                <td class="border-l border-brand-text/10 px-3 py-2 text-right">{{ number_format($kardex->totalSalidasCantidad, 2) }}</td>
                <td class="px-3 py-2"></td>
                <td class="px-3 py-2 text-right">{{ number_format($kardex->totalSalidas, 2) }}</td>
                <td class="border-l border-brand-text/10 px-3 py-2 text-right">{{ number_format($kardex->saldoFinalCantidad, 2) }}</td>
                <td class="px-3 py-2 text-right">{{ number_format($kardex->saldoFinalCostoUnitario, 4) }}</td>
                <td class="px-3 py-2 text-right">S/ {{ number_format($kardex->saldoFinalTotal, 2) }}</td>
            </tr>
        </x-table>
        <p class="text-xs text-brand-text/60">Cantidades en {{ $unidad }}; costos en soles.</p>
    @endif
</div>
