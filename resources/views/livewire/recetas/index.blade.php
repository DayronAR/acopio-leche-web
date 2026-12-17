<div class="space-y-6">
    @if (session('mensaje'))
        <div class="rounded-2xl bg-brand-medium/10 px-4 py-3 text-sm font-medium text-brand-medium">
            {{ session('mensaje') }}
        </div>
    @endif

    <div class="flex items-center justify-between">
        <p class="text-sm text-brand-text/60">{{ $recetas->count() }} receta(s) registradas.</p>
        <x-button type="button" variant="primary" wire:click="nuevo">+ Nueva receta</x-button>
    </div>

    <x-table>
        <x-slot:head>
            <tr>
                <th class="px-4 py-3">Producto</th>
                <th class="px-4 py-3">Categoría</th>
                <th class="px-4 py-3">Ingredientes</th>
                <th class="px-4 py-3">Precio de venta</th>
                <th class="px-4 py-3">Estado</th>
                <th class="px-4 py-3"></th>
            </tr>
        </x-slot:head>
        @forelse ($recetas as $receta)
            <tr wire:key="receta-{{ $receta->id }}" @class(['opacity-50' => ! $receta->activa])>
                <td class="px-4 py-3">
                    <a href="{{ route('recetas.ficha', $receta->id) }}" wire:navigate class="font-medium text-brand-text hover:text-brand-medium hover:underline">
                        {{ $receta->nombre_producto }}
                    </a>
                    @if ($receta->es_demostracion)
                        <x-badge color="pending">DEMO</x-badge>
                    @endif
                </td>
                <td class="px-4 py-3 text-brand-text/70">{{ $receta->categoria->etiqueta() }}</td>
                <td class="px-4 py-3 text-brand-text/70">{{ $receta->ingredientes_count }}</td>
                <td class="px-4 py-3 text-brand-text/70">
                    @if ($receta->productoVenta?->estado?->value === 'CONFIGURADO')
                        S/ {{ number_format($receta->productoVenta->precio_unitario, 2) }}
                    @else
                        <span class="text-brand-text/40">Sin producto de venta configurado</span>
                    @endif
                </td>
                <td class="px-4 py-3">
                    <x-badge :color="$receta->activa ? 'success' : 'neutral'">{{ $receta->activa ? 'Activa' : 'Inactiva' }}</x-badge>
                </td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                    <a href="{{ route('recetas.ficha', $receta->id) }}" wire:navigate class="accion accion-verde"><x-icono nombre="documento" clase="size-3.5" />Ficha técnica</a>
                    <button type="button" wire:click="editar('{{ $receta->id }}')" class="accion accion-verde ml-1.5"><x-icono nombre="lapiz" clase="size-3.5" />Editar</button>
                    @if ($receta->activa)
                        <button type="button" wire:click="cambiarEstado('{{ $receta->id }}', false)" wire:confirm="¿Desactivar esta receta? No podrá usarse para registrar producciones nuevas." class="accion accion-roja ml-1.5">
                            <x-icono nombre="pausa" clase="size-3.5" />Desactivar
                        </button>
                    @else
                        <button type="button" wire:click="cambiarEstado('{{ $receta->id }}', true)" class="accion accion-verde ml-1.5">
                            <x-icono nombre="play" clase="size-3.5" />Reactivar
                        </button>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7">
                    <x-empty-state
                        title="Sin recetas todavía"
                        description="Crea la primera ficha técnica (ingredientes por unidad y precio de venta) para poder registrar producciones con control de stock y costeo."
                        actionLabel="+ Nueva receta"
                        actionWire="nuevo"
                    >
                        <x-slot:icon>
                            <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                <path d="M14 2v6h6" />
                                <path d="M16 13H8" /><path d="M16 17H8" /><path d="M10 9H8" />
                            </svg>
                        </x-slot:icon>
                    </x-empty-state>
                </td>
            </tr>
        @endforelse
    </x-table>

    <x-modal
        nombre="receta-formulario"
        :abierto="$mostrarFormulario"
        :titulo="$recetaId ? 'Editar receta' : 'Nueva receta'"
        tamano="grande"
        cerrar="cancelarFormulario"
    >
        <div class="space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <x-input label="Nombre del producto" type="text" wire:model="nombreProducto" placeholder="Queso fresco" :error="$errors->first('nombreProducto')" />
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-brand-text">Categoría</label>
                    <select wire:model="categoria" class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                        <option value="">Selecciona una categoría…</option>
                        @foreach ($categorias as $c)
                            <option value="{{ $c->value }}">{{ $c->etiqueta() }}</option>
                        @endforeach
                    </select>
                    @error('categoria')
                        <p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <x-input label="Tiempo de preparación (min)" type="number" step="1" wire:model="tiempoPreparacionMinutos" :error="$errors->first('tiempoPreparacionMinutos')" />
                <x-input label="Tiempo de proceso o maduración (min)" type="number" step="1" wire:model="tiempoProcesoMinutos" :error="$errors->first('tiempoProcesoMinutos')" />
            </div>

            <x-input label="Temperatura de conservación" type="text" wire:model="temperaturaConservacion" placeholder="2-6 °C" :error="$errors->first('temperaturaConservacion')" />
            <p class="-mt-2 text-xs text-brand-text/50">El precio de venta y el IGV se configuran en "Productos de venta", no aquí — esta ficha es solo cómo se hace y cuánto cuesta.</p>

            <div class="border-t border-brand-light pt-4">
                <h3 class="text-sm font-semibold text-brand-dark">Ingredientes (por unidad)</h3>
                <p class="mt-1 text-xs text-brand-text/50">Cantidad de cada insumo para hacer UNA sola unidad del producto — no una tanda.</p>

                <div class="mt-4 grid grid-cols-[1fr_140px_auto] gap-2">
                    <select wire:model="insumoParaAgregar" class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                        <option value="">Selecciona un insumo…</option>
                        @foreach ($insumosDisponibles as $insumo)
                            <option value="{{ $insumo->id }}">{{ $insumo->nombre_insumo }} ({{ $insumo->unidad_medida->abreviatura() }})</option>
                        @endforeach
                    </select>
                    <input type="number" step="0.0001" wire:model="cantidadParaAgregar" placeholder="Cantidad por unidad" class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                    <x-button type="button" variant="secondary" wire:click="agregarIngrediente">Agregar</x-button>
                </div>
                @error('insumoParaAgregar')<p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>@enderror
                @error('cantidadParaAgregar')<p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>@enderror
                @error('ingredientes')<p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>@enderror

                <x-table class="mt-4">
                    <x-slot:head>
                        <tr>
                            <th class="px-4 py-3">Insumo</th>
                            <th class="px-4 py-3">Cantidad por unidad</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </x-slot:head>
                    @forelse ($ingredientes as $indice => $ingrediente)
                        <tr wire:key="ingrediente-{{ $indice }}">
                            <td class="px-4 py-3 font-medium text-brand-text">{{ $insumosPorId[$ingrediente['insumoId']]->nombre_insumo ?? 'Insumo' }}</td>
                            <td class="px-4 py-3 text-brand-text/70">
                                {{ number_format((float) $ingrediente['cantidad'], 4) }} {{ $insumosPorId[$ingrediente['insumoId']]->unidad_medida?->abreviatura() }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <button type="button" wire:click="quitarIngrediente({{ $indice }})" class="text-brand-red/70 hover:text-brand-red" aria-label="Quitar">✕</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-4 py-6 text-center text-sm text-brand-text/50">
                                Todavía no agregaste ingredientes a esta receta.
                            </td>
                        </tr>
                    @endforelse
                </x-table>
            </div>
        </div>

        <x-slot:acciones>
            <x-button type="button" variant="primary" wire:click="guardar">Guardar receta</x-button>
            <x-button type="button" variant="secondary" wire:click="cancelarFormulario">Cancelar</x-button>
        </x-slot:acciones>
    </x-modal>
</div>
