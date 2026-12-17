<div class="max-w-4xl space-y-6">
    @if (session('mensaje'))
        <div class="rounded-2xl bg-brand-medium/10 px-4 py-3 text-sm font-medium text-brand-medium">
            {{ session('mensaje') }}
        </div>
    @endif

    <div class="flex items-center justify-between">
        <a href="{{ route('recetas.index') }}" wire:navigate class="accion accion-verde"><x-icono nombre="atras" clase="size-3.5" />Volver a recetas</a>
        <a href="{{ route('recetas.editar', $receta->id) }}" wire:navigate>
            <x-button variant="secondary">Editar receta</x-button>
        </a>
    </div>

    @if ($receta->es_demostracion)
        <div class="rounded-2xl border border-dashed border-brand-amber/50 bg-brand-amber/10 px-4 py-3 text-sm text-brand-amber-text">
            ⚠ Receta de <strong>DEMOSTRACIÓN</strong>: los ingredientes, cantidades y precios son valores aproximados de
            referencia, no la receta real de la planta. Pide los datos reales al productor de lácteos antes de usarla
            para producir.
        </div>
    @endif

    {{-- Cabecera: los datos descriptivos de la ficha técnica --}}
    <x-card class="print:shadow-none">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="font-display text-2xl font-extrabold text-brand-dark">
                    {{ $receta->nombre_producto }}
                    @if ($receta->es_demostracion)
                        <x-badge color="pending">DEMO</x-badge>
                    @endif
                </h1>
                <p class="mt-1 text-sm text-brand-text/60">
                    {{ $receta->categoria->etiqueta() }}
                </p>
            </div>
            <div class="flex flex-col items-end gap-2">
                <x-badge :color="$receta->activa ? 'success' : 'neutral'">{{ $receta->activa ? 'Activa' : 'Inactiva' }}</x-badge>
                <p class="text-xs text-brand-text/50">Ficha emitida el {{ now()->format('d/m/Y') }}</p>
            </div>
        </div>

        <div class="mt-5 grid grid-cols-2 gap-4 border-t border-brand-light pt-5 sm:grid-cols-4">
            <div>
                <p class="text-xs uppercase tracking-wide text-brand-text/50">Tiempo de preparación</p>
                <p class="mt-0.5 font-semibold text-brand-text">{{ $receta->tiempo_preparacion_minutos }} min</p>
            </div>
            <div>
                <p class="text-xs uppercase tracking-wide text-brand-text/50">Tiempo de proceso / maduración</p>
                <p class="mt-0.5 font-semibold text-brand-text">{{ $receta->tiempo_proceso_minutos }} min</p>
            </div>
            <div>
                <p class="text-xs uppercase tracking-wide text-brand-text/50">Temperatura de conservación</p>
                <p class="mt-0.5 font-semibold text-brand-text">{{ $receta->temperatura_conservacion }}</p>
            </div>
            <div>
                <p class="text-xs uppercase tracking-wide text-brand-text/50">Ingredientes</p>
                <p class="mt-0.5 font-semibold text-brand-text">{{ count($costos->porIngrediente) }}</p>
            </div>
        </div>
    </x-card>

    {{-- Tabla de costos: cantidad, costo unitario, % y costo total por ingrediente --}}
    <x-table>
        <x-slot:head>
            <tr>
                <th class="px-4 py-3">Ingrediente</th>
                <th class="px-4 py-3">Cantidad</th>
                <th class="px-4 py-3">Costo unitario</th>
                <th class="px-4 py-3">% del costo</th>
                <th class="px-4 py-3">Costo total</th>
            </tr>
        </x-slot:head>
        @foreach ($costos->porIngrediente as $costoIngrediente)
            @php $unidad = $receta->ingredientes->firstWhere('insumo_id', $costoIngrediente->insumoId)?->insumo?->unidad_medida; @endphp
            <tr wire:key="costo-{{ $costoIngrediente->insumoId }}">
                <td class="px-4 py-3 font-medium text-brand-text">{{ $costoIngrediente->nombreInsumo }}</td>
                <td class="px-4 py-3 text-brand-text/70">{{ number_format($costoIngrediente->cantidad, 4) }} {{ $unidad?->abreviatura() }}</td>
                <td class="px-4 py-3 text-brand-text/70">S/ {{ number_format($costoIngrediente->costoUnitario, 2) }}</td>
                <td class="px-4 py-3 text-brand-text/70">{{ number_format($costoIngrediente->porcentaje, 1) }}%</td>
                <td class="px-4 py-3 font-medium text-brand-text">S/ {{ number_format($costoIngrediente->costoTotal, 2) }}</td>
            </tr>
        @endforeach
    </x-table>

    {{-- Bloque económico --}}
    <div>
        <h3 class="mb-3 font-display text-sm font-bold text-brand-dark">Costo por unidad</h3>

        @if ($costos->precioVentaNeto === null)
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                <x-stat-card label="Costo por unidad" :value="'S/ '.number_format($costos->costoPorUnidad, 2)" color="soft">
                    <x-slot:icon>
                        <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2" /><line x1="2" x2="22" y1="10" y2="10" /></svg>
                    </x-slot:icon>
                </x-stat-card>
            </div>
            <p class="mt-3 text-sm text-brand-text/60">
                Sin precio de venta configurado todavía.
            </p>
        @else
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                <x-stat-card label="Precio de venta al público" :value="'S/ '.number_format($productoVenta->precio_unitario, 2)" color="soft">
                    <x-slot:icon>
                        <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" x2="12" y1="2" y2="22" /><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" /></svg>
                    </x-slot:icon>
                </x-stat-card>
                <x-stat-card label="Impuesto" :value="number_format($costos->tasaIgvAplicada, 2)" unit="%" color="soft">
                    <x-slot:icon>
                        <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10" /><path d="M12 6v6l4 2" /></svg>
                    </x-slot:icon>
                </x-stat-card>
                <x-stat-card label="Precio de venta neto" :value="'S/ '.number_format($costos->precioVentaNeto, 2)" color="soft">
                    <x-slot:icon>
                        <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z" /></svg>
                    </x-slot:icon>
                </x-stat-card>
                <x-stat-card label="Costo por unidad" :value="'S/ '.number_format($costos->costoPorUnidad, 2)" color="soft">
                    <x-slot:icon>
                        <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2" /><line x1="2" x2="22" y1="10" y2="10" /></svg>
                    </x-slot:icon>
                </x-stat-card>
                <x-stat-card label="Costo sobre precio neto" :value="number_format($costos->porcentajeCostoSobreVenta, 1)" unit="%" :color="$costos->porcentajeCostoSobreVenta <= 70 ? 'success' : 'warning'">
                    <x-slot:icon>
                        <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10" /><path d="M12 6v6l4 2" /></svg>
                    </x-slot:icon>
                </x-stat-card>
                <x-stat-card label="Margen de beneficio neto" :value="'S/ '.number_format($costos->margenPorUnidad, 2)" :color="$costos->margenPorUnidad >= 0 ? 'success' : 'danger'">
                    <x-slot:icon>
                        <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 7 13.5 15.5 8.5 10.5 2 17" /><polyline points="16 7 22 7 22 13" /></svg>
                    </x-slot:icon>
                </x-stat-card>
            </div>

            @if ($costos->margenPorUnidad < 0)
                <div class="mt-4 rounded-2xl bg-brand-red-soft px-4 py-3 text-sm font-medium text-brand-red">
                    El precio de venta actual no cubre el costo de producción: cada unidad se vende a pérdida.
                </div>
            @endif
        @endif

        @if (auth()->user()?->rol === \App\Domain\Enums\RolUsuario::ADMINISTRADOR)
            <div class="mt-5 border-t border-brand-light pt-5">
                <h3 class="mb-3 font-display text-sm font-bold text-brand-dark">{{ $productoVenta ? 'Editar precio de venta' : 'Configurar precio de venta' }}</h3>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                    <x-input label="Precio unitario (S/)" type="number" step="0.01" wire:model="precioUnitario" :error="$errors->first('precioUnitario')" />
                    <x-input label="Precio mayorista (S/)" type="number" step="0.01" wire:model="precioMayorista" :error="$errors->first('precioMayorista')" />
                    <x-input label="Cantidad mínima mayorista" type="number" step="1" wire:model="cantidadMinimaMayorista" :error="$errors->first('cantidadMinimaMayorista')" />
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-brand-text">Afectación IGV</label>
                        <select wire:model="tipoAfectacionIgv" class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                            <option value="">Selecciona…</option>
                            @foreach ($tiposAfectacionIgv as $tipo)
                                <option value="{{ $tipo->value }}">{{ $tipo->etiqueta() }}</option>
                            @endforeach
                        </select>
                        @error('tipoAfectacionIgv')<p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>@enderror
                    </div>
                </div>
                <x-button type="button" variant="secondary" class="mt-4" wire:click="guardarPrecio">Guardar precio</x-button>
            </div>
        @endif
    </div>
</div>
