<div class="space-y-6">
    @if (session('mensaje'))
        <div class="rounded-2xl bg-brand-medium/10 px-4 py-3 text-sm font-medium text-brand-medium">
            {{ session('mensaje') }}
        </div>
    @endif
    @error('anular')
        <div class="rounded-2xl bg-brand-red-soft px-4 py-3 text-sm font-medium text-brand-red">{{ $message }}</div>
    @enderror

    <div class="flex items-center justify-between">
        <p class="text-sm text-brand-text/60">{{ $historial->count() }} receta(s) registradas.</p>
        <x-button type="button" variant="primary" wire:click="nuevo">+ Nueva producción</x-button>
    </div>

    <x-table>
        <x-slot:head>
            <tr>
                <th class="px-4 py-3">Fecha</th>
                <th class="px-4 py-3">Producto</th>
                <th class="px-4 py-3">Lote</th>
                <th class="px-4 py-3">Unidades</th>
                <th class="px-4 py-3">Costo</th>
                <th class="px-4 py-3">Responsable</th>
                <th class="px-4 py-3">Estado</th>
                <th class="px-4 py-3"></th>
            </tr>
        </x-slot:head>
        @forelse ($historial as $linea)
            <tr wire:key="linea-{{ $linea->id }}" @class(['opacity-50' => $linea->anulada])>
                <td class="px-4 py-3 text-brand-text/70">{{ $linea->produccion->fecha_produccion->format('d/m/Y') }}</td>
                <td class="px-4 py-3 font-medium text-brand-text">{{ $linea->receta?->nombre_producto }}</td>
                <td class="px-4 py-3 text-brand-text/70">{{ $linea->produccion->codigo_lote }}</td>
                <td class="px-4 py-3 text-brand-text/70">
                    {{ number_format($linea->cantidad_unidades_producidas, 0) }} un.
                </td>
                <td class="px-4 py-3 text-brand-text/70">
                    S/ {{ number_format($linea->costo_total, 2) }}
                    <span class="text-brand-text/40">(S/ {{ number_format($linea->costoPorUnidad(), 2) }}/un.)</span>
                </td>
                <td class="px-4 py-3 text-brand-text/70">{{ $linea->produccion->responsable?->nombre_completo }}</td>
                <td class="px-4 py-3">
                    <x-badge :color="$linea->anulada ? 'danger' : 'success'">{{ $linea->anulada ? 'Anulada' : 'Vigente' }}</x-badge>
                </td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                    @unless ($linea->anulada)
                        <button
                            type="button"
                            wire:click="anular('{{ $linea->produccion_derivado_id }}', '{{ $linea->id }}')"
                            wire:confirm="¿Anular esta receta de la producción? Se repondrá el stock de insumos que consumió; el registro queda en el historial marcado como anulado. Las demás recetas del mismo lote no se ven afectadas."
                            class="accion accion-roja"
                        >
                            <x-icono nombre="prohibido" clase="size-3.5" />Anular
                        </button>
                    @endunless
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8">
                    <x-empty-state
                        title="Sin producción registrada todavía"
                        description="Registra el primer lote de derivados lácteos a partir de una o más recetas para llevar el control de stock y costeo."
                        actionLabel="+ Nueva producción"
                        actionWire="nuevo"
                    >
                        <x-slot:icon>
                            <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83z" />
                                <path d="M2 12a1 1 0 0 0 .58.91l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9A1 1 0 0 0 22 12" />
                                <path d="M2 17a1 1 0 0 0 .58.91l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9A1 1 0 0 0 22 17" />
                            </svg>
                        </x-slot:icon>
                    </x-empty-state>
                </td>
            </tr>
        @endforelse
    </x-table>

    <x-modal nombre="produccion-formulario" :abierto="$mostrarFormulario" titulo="Nueva producción" tamano="grande" cerrar="cancelarFormulario">
        <form wire:submit="guardar" id="modal-produccion-formulario-form" class="space-y-4">
            {{-- Lote y fecha los pone el sistema: la producción es la de hoy. --}}
            <div class="grid grid-cols-2 gap-4">
                <div class="rounded-2xl bg-brand-bg px-4 py-3">
                    <p class="text-xs font-medium text-brand-text-secondary">Código de lote</p>
                    <p class="mt-0.5 font-semibold tabular-nums text-brand-text">{{ $codigoLote }}</p>
                </div>
                <div class="rounded-2xl bg-brand-bg px-4 py-3">
                    <p class="text-xs font-medium text-brand-text-secondary">Fecha de producción</p>
                    <p class="mt-0.5 font-semibold text-brand-text">Hoy, {{ now()->format('d/m/Y') }}</p>
                </div>
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-medium text-brand-text">Observaciones (opcional)</label>
                <textarea wire:model="observaciones" rows="2" class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40"></textarea>
                @error('observaciones')<p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>@enderror
            </div>

            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <label class="text-sm font-medium text-brand-text">Recetas del día</label>
                    <button type="button" wire:click="agregarLinea" class="accion accion-verde"><x-icono nombre="mas" clase="size-3.5" />Agregar receta</button>
                </div>

                @error('lineas')<p class="text-xs font-medium text-brand-red">{{ $message }}</p>@enderror

                @foreach ($lineas as $indice => $linea)
                    <div wire:key="linea-form-{{ $indice }}" class="flex items-start gap-3 rounded-xl border border-brand-text/10 p-3">
                        <div class="flex-1">
                            <label class="mb-1.5 block text-xs font-medium text-brand-text/70">Receta</label>
                            <select wire:model.live="lineas.{{ $indice }}.recetaId" class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                                <option value="">Selecciona una receta…</option>
                                @foreach ($recetas as $receta)
                                    <option value="{{ $receta->id }}">{{ $receta->nombre_producto }}</option>
                                @endforeach
                            </select>
                            @error("lineas.{$indice}.recetaId")<p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>@enderror
                        </div>
                        <div class="w-40">
                            <label class="mb-1.5 block text-xs font-medium text-brand-text/70">Unidades</label>
                            <input type="number" step="1" min="1" wire:model.live="lineas.{{ $indice }}.cantidadUnidades" class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40" />
                            @error("lineas.{$indice}.cantidadUnidades")<p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>@enderror
                        </div>
                        @if (count($lineas) > 1)
                            <button type="button" wire:click="quitarLinea({{ $indice }})" class="accion accion-roja mt-6">
                                <x-icono nombre="basura" clase="size-3.5" />Quitar
                            </button>
                        @endif
                    </div>
                @endforeach

                @if ($recetas->isEmpty())
                    <p class="text-xs text-brand-amber">Aún no hay recetas activas (se crean en la sección Recetas).</p>
                @endif
            </div>

            @if (! empty($requerimientos))
                <div>
                    <h3 class="mb-2 text-sm font-semibold text-brand-text">Consumo de insumos calculado (sumado entre todas las recetas del lote)</h3>
                    <x-table>
                        <x-slot:head>
                            <tr>
                                <th class="px-4 py-3">Insumo</th>
                                <th class="px-4 py-3">Necesario</th>
                                <th class="px-4 py-3">Disponible</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </x-slot:head>
                        @foreach ($requerimientos as $requerimiento)
                            <tr wire:key="req-{{ $requerimiento['insumoId'] }}">
                                <td class="px-4 py-3 font-medium text-brand-text">{{ $requerimiento['nombreInsumo'] }}</td>
                                <td class="px-4 py-3 text-brand-text/70">{{ number_format($requerimiento['cantidadNecesaria'], 2) }} {{ $requerimiento['unidadAbreviatura'] }}</td>
                                <td class="px-4 py-3 text-brand-text/70">{{ number_format($requerimiento['cantidadDisponible'], 2) }} {{ $requerimiento['unidadAbreviatura'] }}</td>
                                <td class="px-4 py-3">
                                    <x-badge :color="$requerimiento['alcanza'] ? 'success' : 'danger'">{{ $requerimiento['alcanza'] ? 'Alcanza' : 'No alcanza' }}</x-badge>
                                </td>
                            </tr>
                        @endforeach
                    </x-table>
                </div>
            @endif

            @if (! empty($faltantes))
                <div class="rounded-2xl border-2 border-brand-red bg-brand-red-soft p-4">
                    <p class="font-display text-sm font-bold text-brand-red">No se puede registrar: falta stock</p>
                    <ul class="mt-3 space-y-2">
                        @foreach ($faltantes as $faltante)
                            <li class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-superficie/60 px-3 py-2 text-sm">
                                <span class="text-brand-text">
                                    <strong>{{ $faltante['nombreInsumo'] }}</strong>:
                                    faltan {{ number_format($faltante['cantidadFaltante'], 2) }} {{ $faltante['unidadAbreviatura'] }}
                                    (necesita {{ number_format($faltante['cantidadNecesaria'], 2) }}, hay {{ number_format($faltante['cantidadDisponible'], 2) }})
                                </span>
                                <a
                                    href="{{ route('insumos.ficha', ['insumo' => $faltante['insumoId']]) }}"
                                    wire:navigate
                                    class="shrink-0 text-sm font-semibold text-brand-red underline"
                                >
                                    Ver insumo →
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </form>

        <x-slot:acciones>
            <x-button type="submit" form="modal-produccion-formulario-form" variant="primary">Registrar producción</x-button>
            <x-button type="button" variant="secondary" wire:click="cancelarFormulario">Cancelar</x-button>
        </x-slot:acciones>
    </x-modal>
</div>
