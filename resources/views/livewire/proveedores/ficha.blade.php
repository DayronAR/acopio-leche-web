<div class="space-y-6">
    @if (session('mensaje'))
        <div class="rounded-2xl bg-brand-medium/10 px-4 py-3 text-sm font-medium text-brand-medium">
            {{ session('mensaje') }}
        </div>
    @endif

    <x-card>
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <h2 class="font-display text-xl font-bold text-brand-dark">{{ $proveedor->nombre }}</h2>
                    <x-badge :color="$proveedor->activo ? 'success' : 'danger'">{{ $proveedor->activo ? 'Activo' : 'Retirado del padrón' }}</x-badge>
                    <x-badge color="neutral">Calificación {{ $proveedor->calificacion->value }}</x-badge>
                </div>
                <dl class="mt-3 grid grid-cols-2 gap-x-8 gap-y-1 text-sm sm:grid-cols-4">
                    <div><dt class="text-brand-text/50">Documento</dt><dd class="font-medium text-brand-text">{{ $proveedor->documento }}</dd></div>
                    <div><dt class="text-brand-text/50">Teléfono</dt><dd class="font-medium text-brand-text">{{ $proveedor->telefono }}</dd></div>
                    <div><dt class="text-brand-text/50">Sector</dt><dd class="font-medium text-brand-text">{{ $proveedor->sector }}</dd></div>
                    <div><dt class="text-brand-text/50">N° de vacas</dt><dd class="font-medium text-brand-text">{{ $proveedor->numero_vacas }}</dd></div>
                </dl>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('proveedores.editar', $proveedor->id) }}" wire:navigate>
                    <x-button variant="secondary">Editar</x-button>
                </a>
                <x-button
                    variant="danger"
                    wire:click="cambiarEstado({{ $proveedor->activo ? 'false' : 'true' }})"
                    wire:confirm="{{ $proveedor->activo ? '¿Retirar a este proveedor del padrón? Conserva su historial.' : '¿Reactivar a este proveedor?' }}"
                >
                    {{ $proveedor->activo ? 'Retirar del padrón' : 'Reactivar' }}
                </x-button>
            </div>
        </div>
    </x-card>

    <x-card>
        <div class="flex items-center justify-between">
            <h3 class="font-display text-base font-bold text-brand-dark">Ubicaciones</h3>
            @if (! $agregandoUbicacion)
                <x-button type="button" variant="secondary" wire:click="abrirFormularioUbicacion">Agregar ubicación</x-button>
            @endif
        </div>
        <p class="mt-1 text-xs text-brand-text/50">Solo ADMINISTRADOR puede ver las coordenadas — son datos personales del proveedor.</p>

        @if ($ubicaciones->isEmpty())
            <p class="mt-3 text-sm text-brand-text/50">Sin ubicación registrada. Se exigirá al editar este proveedor.</p>
        @else
            @php $soloQuedaUnaActiva = $ubicaciones->where('activa', true)->count() <= 1; @endphp
            <ul class="mt-3 space-y-2">
                @foreach ($ubicaciones as $ubicacion)
                    <li wire:key="ubicacion-{{ $ubicacion->id }}" class="flex items-center gap-3 rounded-xl border border-brand-light bg-superficie px-4 py-2.5">
                        <div class="flex-1">
                            <span class="text-sm font-medium text-brand-text">{{ $ubicacion->nombre }}</span>
                            @if ($ubicacion->actual)
                                <x-badge color="success">Actual</x-badge>
                            @elseif ($ubicacion->activa)
                                <x-badge color="neutral">Activa</x-badge>
                            @else
                                <x-badge color="danger">Inactiva</x-badge>
                            @endif
                            @if ($ubicacion->referencia)
                                <p class="text-xs text-brand-text/50">{{ $ubicacion->referencia }}</p>
                            @endif
                            <p class="text-xs text-brand-text/40">{{ number_format((float) $ubicacion->latitud, 6) }}, {{ number_format((float) $ubicacion->longitud, 6) }}</p>
                        </div>
                        @if ($ubicacion->activa && ! $ubicacion->actual)
                            <button type="button" wire:click="marcarComoActual('{{ $ubicacion->id }}')" class="accion accion-verde"><x-icono nombre="check" clase="size-3.5" />Marcar como actual</button>
                        @endif
                        @if ($ubicacion->activa)
                            <button
                                type="button"
                                wire:click="abrirModalBaja('{{ $ubicacion->id }}')"
                                @disabled($soloQuedaUnaActiva)
                                title="{{ $soloQuedaUnaActiva ? 'No se puede dar de baja la última ubicación activa' : '' }}"
                                class="text-xs font-semibold text-brand-red/70 hover:text-brand-red disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                Dar de baja
                            </button>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($agregandoUbicacion)
            <div class="mt-4 space-y-3 rounded-xl border border-brand-light bg-brand-light/30 p-4">
                <x-mapa modo="seleccionar" :lat="$latitudNueva" :lng="$longitudNueva" wire-lat="latitudNueva" wire-lng="longitudNueva" alto="280px" />

                <x-input label="Nombre de la ubicación" type="text" wire:model="nombreNuevaUbicacion" placeholder="Estancia temporada seca" :error="$errors->first('nombreNuevaUbicacion')" />
                <x-input label="Referencia (opcional)" type="text" wire:model="referenciaNueva" />

                <div class="grid grid-cols-2 gap-4">
                    <x-input label="Latitud" type="number" step="0.000001" wire:model="latitudNueva" :error="$errors->first('latitudNueva')" />
                    <x-input label="Longitud" type="number" step="0.000001" wire:model="longitudNueva" :error="$errors->first('longitudNueva')" />
                </div>

                <label class="flex items-center gap-2 text-sm text-brand-text">
                    <input type="checkbox" wire:model="marcarComoActualNueva" class="rounded border-brand-text/30 text-brand-medium focus:ring-brand-medium/40">
                    Marcar como ubicación actual
                </label>

                <div class="flex gap-3">
                    <x-button type="button" variant="primary" wire:click="guardarUbicacion">Guardar ubicación</x-button>
                    <x-button type="button" variant="secondary" wire:click="cancelarUbicacion">Cancelar</x-button>
                </div>
            </div>
        @endif
    </x-card>

    {{-- ?-> : titulo se evalúa aunque abierto sea false (es un prop del componente), y
         $ubicacionParaBaja es null en ese caso. --}}
    <x-modal nombre="baja-ubicacion" :abierto="$ubicacionParaBaja !== null" titulo="Dar de baja «{{ $ubicacionParaBaja?->nombre }}»" cerrar="cancelarBaja">
        @if ($ubicacionParaBaja?->actual)
            @if ($activasRestantesParaBaja->count() === 1)
                <p class="text-sm text-brand-text/70">
                    Es la ubicación ACTUAL. «{{ $activasRestantesParaBaja->first()->nombre }}» pasará a ser la nueva actual automáticamente.
                </p>
            @else
                <p class="text-sm text-brand-text/70">Es la ubicación ACTUAL. Elige cuál pasa a ser la nueva actual:</p>
                <div class="mt-3">
                    <select wire:model="nuevaActualParaBajaId" class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                        <option value="">Selecciona…</option>
                        @foreach ($activasRestantesParaBaja as $candidata)
                            <option value="{{ $candidata->id }}">{{ $candidata->nombre }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        @elseif ($ubicacionParaBaja !== null)
            <p class="text-sm text-brand-text/70">Esta ubicación se dará de baja (no se borra, queda en el historial).</p>
        @endif

        @error('nuevaActualParaBajaId')<p class="mt-2 text-xs font-medium text-brand-red">{{ $message }}</p>@enderror

        <x-slot:acciones>
            <x-button type="button" variant="danger" wire:click="confirmarBaja">Dar de baja</x-button>
            <x-button type="button" variant="secondary" wire:click="cancelarBaja">Cancelar</x-button>
        </x-slot:acciones>
    </x-modal>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <x-card>
            <h3 class="font-display text-base font-bold text-brand-dark">Calidad promedio</h3>
            @if ($calidadPromedio)
                <div class="mt-3 grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-xs text-brand-text/50">Densidad</p>
                        <p class="font-display text-2xl font-bold text-brand-dark">{{ $calidadPromedio['densidad'] }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-brand-text/50">Grasa</p>
                        <p class="font-display text-2xl font-bold text-brand-dark">{{ $calidadPromedio['grasa'] }}%</p>
                    </div>
                </div>
                <p class="mt-2 text-xs text-brand-text/50">Basado en {{ $calidadPromedio['muestras'] }} análisis normal(es).</p>
            @else
                <p class="mt-3 text-sm text-brand-text/50">Todavía no tiene análisis de calidad registrados.</p>
            @endif
        </x-card>

        <x-card>
            <h3 class="font-display text-base font-bold text-brand-dark">Sanciones</h3>
            <p class="mt-3 text-sm text-brand-text/50">Sin sanciones registradas.</p>
        </x-card>

        <x-card>
            <h3 class="font-display text-base font-bold text-brand-dark">Pagos recientes</h3>
            @forelse ($proveedor->pagos as $pago)
                <div class="mt-2 flex items-center justify-between text-sm">
                    <span class="text-brand-text/70">{{ $pago->fecha_hora->format('d/m/Y') }}</span>
                    <span class="font-semibold text-brand-dark">S/ {{ number_format($pago->monto, 2) }}</span>
                </div>
            @empty
                <p class="mt-3 text-sm text-brand-text/50">Todavía no tiene pagos registrados.</p>
            @endforelse
        </x-card>
    </div>

    <x-card>
        <h3 class="font-display text-base font-bold text-brand-dark">Entregas recientes</h3>
        <div class="mt-4">
            <x-table>
                <x-slot:head>
                    <tr>
                        <th class="px-4 py-3">Fecha</th>
                        <th class="px-4 py-3">Centro</th>
                        <th class="px-4 py-3">Turno</th>
                        <th class="px-4 py-3">Litros</th>
                        <th class="px-4 py-3">Estado</th>
                    </tr>
                </x-slot:head>
                @forelse ($proveedor->entregas as $entrega)
                    <tr wire:key="entrega-{{ $entrega->id }}">
                        <td class="px-4 py-3 text-brand-text/70">{{ $entrega->fecha->format('d/m/Y') }}</td>
                        <td class="px-4 py-3 text-brand-text/70">{{ $entrega->centroAcopio?->nombre }}</td>
                        <td class="px-4 py-3 text-brand-text/70">{{ $entrega->turno->value }}</td>
                        <td class="px-4 py-3 text-brand-text/70">{{ number_format($entrega->volumen_litros, 1) }} L</td>
                        <td class="px-4 py-3">
                            <x-badge :color="match($entrega->estado_tipo) {
                                'Aceptada', 'Liquidada' => 'success',
                                'Rechazada' => 'danger',
                                'Cancelada' => 'neutral',
                                default => 'pending',
                            }">
                                {{ $entrega->estado_tipo }}
                            </x-badge>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <x-empty-state
                                title="Sin entregas registradas"
                                description="Las entregas de este proveedor aparecerán aquí en cuanto se registren desde la app móvil."
                            >
                                <x-slot:icon>
                                    <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M12 22a7 7 0 0 0 7-7c0-2-1-3.9-3-5.5s-3.5-4-4-6.5c-.5 2.5-2 4.9-4 6.5C6 11.1 5 13 5 15a7 7 0 0 0 7 7z" />
                                    </svg>
                                </x-slot:icon>
                            </x-empty-state>
                        </td>
                    </tr>
                @endforelse
            </x-table>
        </div>
    </x-card>
</div>
