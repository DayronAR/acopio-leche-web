<div class="space-y-6">
    @if (session('mensaje'))
        <div class="rounded-2xl bg-brand-medium/10 px-4 py-3 text-sm font-medium text-brand-medium">
            {{ session('mensaje') }}
        </div>
    @endif

    <div class="flex items-center justify-between">
        <p class="text-sm text-brand-text/60">{{ $compras->count() }} compra(s) registradas.</p>
        <x-button type="button" variant="primary" wire:click="nuevo">+ Nueva compra</x-button>
    </div>

    <x-table>
        <x-slot:head>
            <tr>
                <th class="px-4 py-3">Fecha</th>
                <th class="px-4 py-3">Comprobante</th>
                <th class="px-4 py-3">Insumos</th>
                <th class="px-4 py-3">Total</th>
                <th class="px-4 py-3">Registrada por</th>
                <th class="px-4 py-3">Estado</th>
                <th class="px-4 py-3"></th>
            </tr>
        </x-slot:head>
        @forelse ($compras as $compra)
            <tr wire:key="compra-{{ $compra->id }}" @class(['opacity-50' => $compra->anulada])>
                <td class="px-4 py-3 text-brand-text/70">{{ $compra->fecha->format('d/m/Y') }}</td>
                <td class="px-4 py-3 text-brand-text/70">{{ $compra->numero_comprobante }}</td>
                <td class="px-4 py-3 text-brand-text/70">
                    {{ $compra->lineas->map(fn ($l) => "{$l->cantidad} × {$l->insumo?->nombre_insumo}")->implode(', ') }}
                </td>
                <td class="px-4 py-3 font-medium text-brand-text">S/ {{ number_format($compra->lineas->sum('subtotal'), 2) }}</td>
                <td class="px-4 py-3 text-brand-text/70">{{ $compra->usuario?->nombre_completo }}</td>
                <td class="px-4 py-3">
                    <x-badge :color="$compra->anulada ? 'danger' : 'success'">{{ $compra->anulada ? 'Anulada' : 'Vigente' }}</x-badge>
                    @if ($compra->anulada)
                        <p class="mt-1 text-xs text-brand-text/50">{{ $compra->motivo_anulacion }}</p>
                    @endif
                </td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                    @unless ($compra->anulada)
                        <button type="button" wire:click="abrirModalAnular('{{ $compra->id }}')" class="accion accion-roja">
                            <x-icono nombre="prohibido" clase="size-3.5" />Anular
                        </button>
                    @endunless
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7">
                    <x-empty-state
                        title="Sin compras registradas todavía"
                        description="Registra la primera compra de insumos para llevar el control de stock y el costo promedio."
                        actionLabel="+ Nueva compra"
                        actionWire="nuevo"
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

    <x-modal nombre="anular-compra" :abierto="$compraIdParaAnular !== null" titulo="Anular compra" cerrar="cancelarAnular">
        <p class="text-sm text-brand-text/60">
            Se repondrá el stock de todos los insumos de esta compra y se recalculará su costo promedio. Indica el motivo de la anulación.
        </p>

        @if (! empty($erroresAnulacion))
            <div class="mt-4 rounded-xl bg-brand-red-soft px-4 py-3 text-sm text-brand-red">
                <p class="font-semibold">No se puede anular: ya se consumió parte del stock que aportó.</p>
                <ul class="mt-2 space-y-1">
                    @foreach ($erroresAnulacion as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="mt-4">
            <label class="mb-1.5 block text-sm font-medium text-brand-text">Motivo</label>
            <textarea
                wire:model="motivoAnulacion"
                rows="3"
                class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40"
                placeholder="Ej. el producto entregado no coincide con el pedido"
            ></textarea>
            @error('motivoAnulacion')
                <p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>
            @enderror
        </div>

        <x-slot:acciones>
            <x-button type="button" variant="danger" wire:click="confirmarAnular">Anular compra</x-button>
            <x-button type="button" variant="secondary" wire:click="cancelarAnular">Cancelar</x-button>
        </x-slot:acciones>
    </x-modal>

    <x-modal nombre="compra-formulario" :abierto="$mostrarFormulario" titulo="Nueva compra" tamano="grande" cerrar="cancelarFormulario">
        <div class="space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <x-input label="N.° de comprobante del proveedor (opcional)" type="text" wire:model="numeroComprobante" placeholder="F001-000123" :error="$errors->first('numeroComprobante')" />
                    <p class="mt-1.5 text-xs text-brand-text-secondary">Si lo dejas vacío se genera uno interno.</p>
                </div>
                <div class="rounded-2xl bg-brand-bg px-4 py-3">
                    <p class="text-xs font-medium text-brand-text-secondary">Fecha</p>
                    <p class="mt-0.5 font-semibold text-brand-text">Hoy, {{ now()->format('d/m/Y') }}</p>
                </div>
            </div>

            <div class="border-t border-brand-light pt-4">
                <h3 class="text-sm font-semibold text-brand-dark">Insumos</h3>

                <div class="mt-4 grid grid-cols-[1fr_120px_120px_auto] gap-2">
                    <select wire:model="insumoParaAgregar" class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                        <option value="">Selecciona un insumo…</option>
                        @foreach ($insumos as $insumo)
                            <option value="{{ $insumo->id }}">{{ $insumo->nombre_insumo }} ({{ $insumo->unidad_medida->abreviatura() }})</option>
                        @endforeach
                    </select>
                    <input type="number" step="0.0001" min="0.0001" wire:model="cantidadParaAgregar" placeholder="Cantidad" class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                    <input type="number" step="0.01" min="0.01" wire:model="costoUnitarioParaAgregar" placeholder="Costo unit." class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                    <x-button type="button" variant="secondary" wire:click="agregarLinea">Agregar</x-button>
                </div>
                @error('insumoParaAgregar')<p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>@enderror
                @error('cantidadParaAgregar')<p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>@enderror
                @error('costoUnitarioParaAgregar')<p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>@enderror
                @error('lineas')<p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>@enderror
                @if ($insumos->isEmpty())
                    <p class="mt-1.5 text-xs text-brand-amber">No hay insumos de origen Compra activos.</p>
                @endif

                @if (! empty($lineas))
                    <x-table class="mt-4">
                        <x-slot:head>
                            <tr>
                                <th class="px-4 py-3">Insumo</th>
                                <th class="px-4 py-3">Cantidad</th>
                                <th class="px-4 py-3">Costo unitario</th>
                                <th class="px-4 py-3">Subtotal</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </x-slot:head>
                        @foreach ($lineas as $indice => $linea)
                            <tr wire:key="linea-compra-{{ $indice }}">
                                <td class="px-4 py-3 font-medium text-brand-text">{{ $insumos[$linea['insumoId']]->nombre_insumo ?? 'Insumo' }}</td>
                                <td class="px-4 py-3 text-brand-text/70">{{ $linea['cantidad'] }}</td>
                                <td class="px-4 py-3 text-brand-text/70">S/ {{ number_format((float) $linea['costoUnitario'], 2) }}</td>
                                <td class="px-4 py-3 font-medium text-brand-text">S/ {{ number_format((float) $linea['cantidad'] * (float) $linea['costoUnitario'], 2) }}</td>
                                <td class="px-4 py-3 text-right">
                                    <button type="button" wire:click="quitarLinea({{ $indice }})" class="text-brand-red/70 hover:text-brand-red" aria-label="Quitar">✕</button>
                                </td>
                            </tr>
                        @endforeach
                    </x-table>
                @endif
            </div>
        </div>

        <x-slot:acciones>
            <x-button type="button" variant="primary" wire:click="guardar">Registrar compra</x-button>
            <x-button type="button" variant="secondary" wire:click="cancelarFormulario">Cancelar</x-button>
        </x-slot:acciones>
    </x-modal>
</div>
