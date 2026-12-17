<div class="max-w-3xl space-y-6">
    <x-card>
        <h3 class="font-display text-base font-bold text-brand-dark">Cliente</h3>

        <div class="mt-4 space-y-4">
            <div>
                <label class="mb-1.5 block text-sm font-medium text-brand-text">Documento</label>
                <select wire:model.live="tipoDocumentoCliente" class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                    <option value="">Cliente varios (sin identificar)</option>
                    @foreach ($tiposDocumento as $tipo)
                        <option value="{{ $tipo->value }}">{{ $tipo->etiqueta() }}</option>
                    @endforeach
                </select>
                @if ($tipoDocumentoCliente === '')
                    <p class="mt-1.5 text-xs text-brand-text/50">Solo permitido para ventas menores a S/ {{ number_format($umbralClienteVarios, 2) }}.</p>
                @endif
            </div>

            @if ($tipoDocumentoCliente !== '')
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-input label="Número de documento" type="text" inputmode="numeric" wire:model.live.debounce.500ms="numeroDocumentoCliente" :error="$errors->first('numeroDocumentoCliente')" />
                        <p wire:loading wire:target="numeroDocumentoCliente" class="mt-1.5 text-xs text-brand-text/60">Buscando datos…</p>
                        @if ($avisoDocumento)
                            <p wire:loading.remove wire:target="numeroDocumentoCliente" class="mt-1.5 text-xs font-medium text-brand-amber-text">{{ $avisoDocumento }}</p>
                        @endif
                    </div>
                    <x-input label="Nombre o razón social" type="text" wire:model="nombreCliente" :error="$errors->first('nombreCliente')" />
                </div>
                <x-input label="Dirección (opcional)" type="text" wire:model="direccionCliente" :error="$errors->first('direccionCliente')" />
            @endif
        </div>
    </x-card>

    <x-card>
        <h3 class="font-display text-base font-bold text-brand-dark">Productos</h3>

        <div class="mt-4 grid grid-cols-[1fr_120px_auto] gap-2">
            <select wire:model="productoParaAgregar" class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                <option value="">Selecciona un producto…</option>
                @foreach ($productos as $producto)
                    @if ($producto->estado->value !== 'CONFIGURADO')
                        <option value="{{ $producto->id }}" disabled>{{ $producto->nombre }} — {{ $producto->estado->etiqueta() }}</option>
                    @elseif (($stockPorProducto[$producto->id] ?? 0) <= 0)
                        <option value="{{ $producto->id }}" disabled>{{ $producto->nombre }} — No disponible (stock: {{ $stockPorProducto[$producto->id] ?? 0 }})</option>
                    @else
                        <option value="{{ $producto->id }}">{{ $producto->nombre }}</option>
                    @endif
                @endforeach
            </select>
            <input type="number" step="1" min="1" wire:model="cantidadParaAgregar" placeholder="Cantidad" class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
            <x-button type="button" variant="secondary" wire:click="agregarLinea">Agregar</x-button>
        </div>
        @error('productoParaAgregar')<p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>@enderror
        @error('cantidadParaAgregar')<p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>@enderror
        @error('lineas')<p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>@enderror
        @if (! $hayProductosVendibles)
            <p class="mt-1.5 text-xs text-brand-amber">No hay productos configurados todavía. <a href="{{ route('productos-venta.index') }}" wire:navigate class="font-semibold underline">Configurar en Productos de venta →</a></p>
        @endif

        @if (! empty($lineasCalculadas))
            <x-table class="mt-4">
                <x-slot:head>
                    <tr>
                        <th class="px-4 py-3">Producto</th>
                        <th class="px-4 py-3">Cantidad</th>
                        <th class="px-4 py-3">Precio aplicado</th>
                        <th class="px-4 py-3">Subtotal</th>
                        <th class="px-4 py-3">Disponible</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </x-slot:head>
                @foreach ($lineasCalculadas as $indice => $linea)
                    <tr wire:key="linea-{{ $indice }}">
                        <td class="px-4 py-3 font-medium text-brand-text">{{ $linea['nombreProducto'] }}</td>
                        <td class="px-4 py-3 text-brand-text/70">{{ $linea['cantidad'] }}</td>
                        <td class="px-4 py-3 text-brand-text/70">S/ {{ number_format($linea['precioAplicado'], 2) }} <span class="text-xs text-brand-text/40">({{ $linea['tipoPrecio'] }})</span></td>
                        <td class="px-4 py-3 font-medium text-brand-text">S/ {{ number_format($linea['subtotal'], 2) }}</td>
                        <td class="px-4 py-3">
                            <x-badge :color="$linea['alcanza'] ? 'success' : 'danger'">{{ $linea['cantidadDisponible'] }} disp.</x-badge>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <button type="button" wire:click="quitarLinea({{ $indice }})" class="text-brand-red/70 hover:text-brand-red" aria-label="Quitar">✕</button>
                        </td>
                    </tr>
                @endforeach
            </x-table>

            <div class="mt-4 flex items-center justify-end gap-3 border-t border-brand-light pt-4">
                <span class="text-sm text-brand-text/60">Total</span>
                <span class="font-display text-xl font-extrabold text-brand-dark">S/ {{ number_format($total, 2) }}</span>
            </div>
        @endif
    </x-card>

    @if (! empty($faltantes))
        <div class="rounded-2xl border-2 border-brand-red bg-brand-red-soft p-4">
            <p class="font-display text-sm font-bold text-brand-red">No se puede registrar: falta stock</p>
            <ul class="mt-3 space-y-2">
                @foreach ($faltantes as $faltante)
                    <li class="rounded-xl bg-superficie/60 px-3 py-2 text-sm text-brand-text">
                        <strong>{{ $faltante['nombreProducto'] }}</strong>:
                        faltan {{ $faltante['cantidadFaltante'] }} (pidió {{ $faltante['cantidadNecesaria'] }}, hay {{ $faltante['cantidadDisponible'] }})
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="flex gap-3">
        <x-button type="button" variant="primary" wire:click="guardar">Registrar venta</x-button>
        <a href="{{ route('ventas.index') }}" wire:navigate>
            <x-button type="button" variant="secondary">Cancelar</x-button>
        </a>
    </div>
</div>
