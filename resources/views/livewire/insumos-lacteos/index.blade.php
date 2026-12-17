<div class="space-y-6">
    @if (session('mensaje'))
        <div class="rounded-2xl bg-brand-medium/10 px-4 py-3 text-sm font-medium text-brand-medium">
            {{ session('mensaje') }}
        </div>
    @endif

    <div class="flex items-center justify-between">
        <div class="flex items-center gap-4">
            <p class="text-sm text-brand-text/60">{{ $insumos->count() }} insumo(s) registrados.</p>
            <label class="flex items-center gap-2 text-sm text-brand-text/70">
                <input type="checkbox" wire:model.live="mostrarDadosDeBaja" class="rounded border-brand-dark/30 text-brand-medium focus:ring-brand-medium">
                Mostrar dados de baja
            </label>
        </div>
        <x-button type="button" variant="primary" wire:click="nuevo">+ Nuevo insumo</x-button>
    </div>

    <x-table>
        <x-slot:head>
            <tr>
                <th class="px-4 py-3">Insumo</th>
                <th class="px-4 py-3">Origen</th>
                <th class="px-4 py-3">Stock</th>
                <th class="px-4 py-3">Precio/unidad</th>
                <th class="px-4 py-3">Estado</th>
                <th class="px-4 py-3"></th>
            </tr>
        </x-slot:head>
        @forelse ($insumos as $insumo)
            <tr wire:key="insumo-{{ $insumo->id }}" @class(['opacity-50' => ! $insumo->activo])>
                <td class="px-4 py-3">
                    <a href="{{ route('insumos.ficha', $insumo->id) }}" wire:navigate class="font-medium text-brand-text hover:text-brand-medium hover:underline">
                        {{ $insumo->nombre_insumo }}
                    </a>
                </td>
                <td class="px-4 py-3"><x-badge color="neutral">{{ $insumo->origen_ingreso->etiqueta() }}</x-badge></td>
                <td class="px-4 py-3 text-brand-text/70">
                    {{ number_format($insumo->cantidad_disponible, 2) }} {{ $insumo->unidad_medida->abreviatura() }}
                    @if ($insumo->stockBajo())
                        <x-badge color="danger" class="ml-1.5">Stock bajo</x-badge>
                    @endif
                </td>
                <td class="px-4 py-3 text-brand-text/70">S/ {{ number_format($insumo->precio_por_unidad, 2) }}</td>
                <td class="px-4 py-3">
                    <x-badge :color="$insumo->activo ? 'success' : 'neutral'">{{ $insumo->activo ? 'Activo' : 'Dado de baja' }}</x-badge>
                </td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                    @if ($insumo->activo)
                        @if ($insumo->origen_ingreso->value === 'ACOPIO')
                            <button type="button" wire:click="prepararIngresoAcopio('{{ $insumo->id }}')" class="accion accion-verde">
                                <x-icono nombre="gota" clase="size-3.5" />Ingreso de acopio
                            </button>
                        @else
                            <a href="{{ route('compras.crear') }}" wire:navigate class="accion accion-verde">
                                <x-icono nombre="carrito" clase="size-3.5" />Registrar compra
                            </a>
                        @endif
                    @endif
                    <button type="button" wire:click="editar('{{ $insumo->id }}')" class="accion accion-verde ml-1.5"><x-icono nombre="lapiz" clase="size-3.5" />Editar</button>
                    @if ($insumo->activo)
                        <button type="button" wire:click="abrirModalBaja('{{ $insumo->id }}')" class="accion accion-roja ml-1.5">
                            <x-icono nombre="pausa" clase="size-3.5" />Dar de baja
                        </button>
                    @else
                        <button type="button" wire:click="reactivar('{{ $insumo->id }}')" wire:confirm="¿Reactivar este insumo? Volverá a estar disponible en recetas y producciones nuevas." class="accion accion-verde ml-1.5">
                            <x-icono nombre="play" clase="size-3.5" />Reactivar
                        </button>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6">
                    <x-empty-state
                        title="Sin insumos registrados todavía"
                        description="Registra los insumos (leche, cuajo, fermentos, envases) para controlar el stock disponible para producción."
                        actionLabel="+ Nuevo insumo"
                        actionWire="nuevo"
                    >
                        <x-slot:icon>
                            <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z" />
                                <path d="M12 22V12" />
                                <polyline points="3.29 7 12 12 20.71 7" />
                                <path d="m7.5 4.27 9 5.15" />
                            </svg>
                        </x-slot:icon>
                    </x-empty-state>
                </td>
            </tr>
        @endforelse
    </x-table>

    @include('livewire.insumos-lacteos._modal-ingreso-acopio', ['abierto' => $insumoIdParaIngresoAcopio !== null, 'nombreInsumo' => $nombreInsumoParaIngresoAcopio])
    @include('livewire.insumos-lacteos._modal-baja', ['abierto' => $insumoIdParaBaja !== null])

    <x-modal
        nombre="insumo-formulario"
        :abierto="$mostrarFormulario"
        :titulo="$insumoId ? 'Editar insumo' : 'Nuevo insumo'"
        cerrar="cancelarFormulario"
    >
        <form wire:submit="guardar" id="modal-insumo-formulario-form" class="space-y-4">
            <x-input label="Nombre del insumo" type="text" wire:model="nombreInsumo" placeholder="Leche cruda, Cuajo líquido…" :error="$errors->first('nombreInsumo')" />

            <div>
                <label class="mb-1.5 block text-sm font-medium text-brand-text">Unidad de medida</label>
                <select wire:model="unidadMedida" class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                    <option value="">Selecciona una unidad…</option>
                    @foreach ($unidades as $u)
                        <option value="{{ $u->value }}">{{ $u->etiqueta() }}</option>
                    @endforeach
                </select>
                @error('unidadMedida')
                    <p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-2 gap-4">
                <x-input label="Precio por unidad (S/)" type="number" step="0.01" wire:model="precioPorUnidad" :error="$errors->first('precioPorUnidad')" />
                <x-input label="Stock mínimo" type="number" step="0.01" wire:model="stockMinimo" :error="$errors->first('stockMinimo')" />
            </div>
            <p class="-mt-2 text-xs text-brand-text/50">Cuando el stock llegue a este mínimo o menos, el listado muestra la alerta de "Stock bajo".</p>

            @if (! $insumoId)
                <div class="grid grid-cols-2 gap-4">
                    <x-input label="Cantidad inicial" type="number" step="0.01" wire:model="cantidadInicial" :error="$errors->first('cantidadInicial')" />
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-brand-text">Origen del ingreso</label>
                        <select wire:model="origenIngreso" class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                            @foreach ($origenesIngreso as $origen)
                                <option value="{{ $origen->value }}">{{ $origen->etiqueta() }}</option>
                            @endforeach
                        </select>
                        @error('origenIngreso')<p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>@enderror
                    </div>
                </div>
                <p class="-mt-2 text-xs text-brand-text/50">
                    Cuánto hay ahora mismo de este insumo. Puede quedar en 0 si todavía no llega — queda registrado como un ingreso en su historial.
                    El origen es fijo para siempre: "Compra" se repone desde Compras, "Acopio" (la leche) se repone desde "Ingreso de acopio".
                </p>
            @else
                <p class="text-xs text-brand-text/50">
                    El stock disponible no se edita aquí: se actualiza desde
                    {{ $origenIngreso === 'ACOPIO' ? '"Ingreso de acopio"' : 'Compras' }}
                    o al consumirse en una producción. Origen fijo:
                    {{ \App\Domain\Enums\OrigenIngresoInsumo::from($origenIngreso)->etiqueta() }}.
                </p>
            @endif
        </form>

        <x-slot:acciones>
            <x-button type="submit" form="modal-insumo-formulario-form" variant="primary">Guardar</x-button>
            <x-button type="button" variant="secondary" wire:click="cancelarFormulario">Cancelar</x-button>
        </x-slot:acciones>
    </x-modal>
</div>
