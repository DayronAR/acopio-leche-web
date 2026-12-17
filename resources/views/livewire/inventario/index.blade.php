<div class="space-y-6">
    @if (session('mensaje'))
        <div class="rounded-2xl bg-brand-medium/10 px-4 py-3 text-sm font-medium text-brand-medium">
            {{ session('mensaje') }}
        </div>
    @endif

    <div class="flex items-center justify-between">
        <h1 class="font-display text-xl font-bold text-brand-dark">Stock de insumos</h1>
        <a href="{{ route('inventario.kardex') }}" wire:navigate class="accion accion-verde"><x-icono nombre="lista" clase="size-3.5" />Ver kardex</a>
    </div>

    <x-table>
        <x-slot:head>
            <tr>
                <th class="px-4 py-3">Insumo</th>
                <th class="px-4 py-3">Origen</th>
                <th class="px-4 py-3">Stock disponible</th>
                <th class="px-4 py-3">Costo por unidad</th>
                <th class="px-4 py-3"></th>
            </tr>
        </x-slot:head>
        @forelse ($insumos as $insumo)
            <tr wire:key="stock-insumo-{{ $insumo->id }}">
                <td class="px-4 py-3 font-medium text-brand-text">{{ $insumo->nombre_insumo }}</td>
                <td class="px-4 py-3"><x-badge color="neutral">{{ $insumo->origen_ingreso->etiqueta() }}</x-badge></td>
                <td class="px-4 py-3">
                    <x-badge :color="$insumo->stockBajo() ? 'danger' : 'success'">
                        {{ number_format($insumo->cantidad_disponible, 2) }} {{ $insumo->unidad_medida->abreviatura() }}
                    </x-badge>
                </td>
                <td class="px-4 py-3 text-brand-text/70">S/ {{ number_format($insumo->precio_por_unidad, 4) }}</td>
                <td class="px-4 py-3 text-right">
                    <a href="{{ route('inventario.kardex', ['articulo' => 'insumo:'.$insumo->id]) }}" wire:navigate class="accion accion-verde mr-1.5"><x-icono nombre="lista" clase="size-3.5" />Kardex</a>
                    <button type="button" wire:click="abrirModalAjuste('{{ $insumo->id }}')" class="accion accion-verde"><x-icono nombre="ajustes" clase="size-3.5" />Ajustar</button>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-4 py-10 text-center text-brand-text/50">Sin insumos activos.</td></tr>
        @endforelse
    </x-table>

    <h1 class="font-display text-xl font-bold text-brand-dark">Stock de productos de venta</h1>

    <x-table>
        <x-slot:head>
            <tr>
                <th class="px-4 py-3">Producto</th>
                <th class="px-4 py-3">Stock disponible</th>
                <th class="px-4 py-3"></th>
            </tr>
        </x-slot:head>
        @forelse ($productos as $producto)
            <tr wire:key="stock-producto-{{ $producto->id }}">
                <td class="px-4 py-3 font-medium text-brand-text">{{ $producto->nombre }}</td>
                <td class="px-4 py-3 text-brand-text/70">{{ $producto->stock_propio }} {{ $producto->unidad_medida->abreviatura() }}</td>
                <td class="px-4 py-3 text-right">
                    <a href="{{ route('inventario.kardex', ['articulo' => 'producto:'.$producto->id]) }}" wire:navigate class="accion accion-verde"><x-icono nombre="lista" clase="size-3.5" />Kardex</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="3" class="px-4 py-10 text-center text-brand-text/50">Sin productos configurados.</td></tr>
        @endforelse
    </x-table>

    <x-modal nombre="ajuste-inventario" :abierto="$insumoIdParaAjuste !== null" titulo="Ajustar «{{ $nombreInsumoParaAjuste }}»" cerrar="cancelarAjuste">
        <div class="space-y-4">
            <div>
                <label class="mb-1.5 block text-sm font-medium text-brand-text">Tipo de ajuste</label>
                <select wire:model="tipoAjuste" class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                    <option value="">Selecciona…</option>
                    @foreach ($tiposAjuste as $tipo)
                        <option value="{{ $tipo->value }}">{{ $tipo->etiqueta() }}</option>
                    @endforeach
                </select>
                @error('tipoAjuste')<p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>@enderror
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-brand-text">Sentido</label>
                    <select wire:model="sentidoAjuste" class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                        <option value="RESTAR">Restar del stock</option>
                        <option value="SUMAR">Sumar al stock</option>
                    </select>
                </div>
                <x-input label="Cantidad" type="number" step="0.0001" wire:model="cantidadAjuste" :error="$errors->first('cantidadAjuste')" />
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-medium text-brand-text">Motivo</label>
                <textarea wire:model="motivoAjuste" rows="2" class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40"></textarea>
                @error('motivoAjuste')<p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>@enderror
            </div>
        </div>

        <x-slot:acciones>
            <x-button type="button" variant="primary" wire:click="registrarAjuste">Registrar ajuste</x-button>
            <x-button type="button" variant="secondary" wire:click="cancelarAjuste">Cancelar</x-button>
        </x-slot:acciones>
    </x-modal>
</div>
