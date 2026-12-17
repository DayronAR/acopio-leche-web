<div class="space-y-6">
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
        <x-stat-card color="destacada" size="lg" label="Litros hoy" :value="number_format($litrosHoy, 1)" unit="L" class="col-span-2">
            <x-slot:icon>
                <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22a7 7 0 0 0 7-7c0-2-1-3.9-3-5.5s-3.5-4-4-6.5c-.5 2.5-2 4.9-4 6.5C6 11.1 5 13 5 15a7 7 0 0 0 7 7z" />
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card color="soft" label="Proveedores activos" :value="$totalActivos">
            <x-slot:icon>
                <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                    <path d="M16 3.128a4 4 0 0 1 0 7.744" />
                    <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                    <circle cx="9" cy="7" r="4" />
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card :color="$alertasCalidad > 0 ? 'danger' : 'success'" label="Alertas de calidad (hoy)" :value="$alertasCalidad">
            <x-slot:icon>
                @if ($alertasCalidad > 0)
                    <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3" />
                        <path d="M12 9v4" />
                        <path d="M12 17h.01" />
                    </svg>
                @else
                    <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z" />
                        <path d="m9 12 2 2 4-4" />
                    </svg>
                @endif
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card color="warning" label="Rutas en curso" :value="$rutasEnCurso">
            <x-slot:icon>
                <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2" />
                    <path d="M15 18H9" />
                    <path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14" />
                    <circle cx="17" cy="18" r="2" />
                    <circle cx="7" cy="18" r="2" />
                </svg>
            </x-slot:icon>
        </x-stat-card>
    </div>

    @php
        $maximo = max(1, max(array_column($litrosSemana, 'litros')));
        $totalSemana = array_sum(array_column($litrosSemana, 'litros'));
        $entregaron = max(0, $totalActivos - $proveedoresSinEntregar);
        $avance = $totalActivos > 0 ? round($entregaron / $totalActivos * 100) : 0;
    @endphp
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <x-card elevable class="lg:col-span-2">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="font-display text-base font-bold text-brand-text">Litros de los últimos 7 días</h3>
                    <p class="text-sm text-brand-text-secondary">Entregas aceptadas por día</p>
                </div>
                <p class="font-display text-2xl font-extrabold tabular-nums text-brand-text"><span x-data x-contar>{{ number_format($totalSemana, 1) }}</span> <span class="text-sm font-semibold text-brand-text-secondary">L</span></p>
            </div>
            <div class="mt-6 flex h-44 items-end gap-2 sm:gap-4">
                @foreach ($litrosSemana as $i => $dia)
                    <div class="group flex h-full flex-1 flex-col items-center justify-end gap-2" title="{{ $dia['fecha'] }}: {{ number_format($dia['litros'], 1) }} L">
                        <span class="text-xs font-semibold tabular-nums text-brand-text-secondary opacity-0 transition group-hover:opacity-100">{{ number_format($dia['litros'], 0) }}</span>
                        <div
                            @class([
                                'barra-crece w-full max-w-12 rounded-xl transition-colors',
                                'bg-brand-amber' => $dia['hoy'],
                                'bg-brand-dark/80 group-hover:bg-brand-dark' => ! $dia['hoy'],
                            ])
                            style="--i: {{ $i }}; height: {{ max(4, round($dia['litros'] / $maximo * 100)) }}%"
                        ></div>
                        <span @class(['text-xs font-semibold', 'text-brand-text' => $dia['hoy'], 'text-brand-text-secondary' => ! $dia['hoy']])>{{ $dia['etiqueta'] }}</span>
                    </div>
                @endforeach
            </div>
        </x-card>

        <x-card elevable>
            <h3 class="font-display text-base font-bold text-brand-text">Recojo de hoy</h3>
            <p class="text-sm text-brand-text-secondary">Proveedores activos que ya entregaron</p>
            <p class="mt-6 font-display text-4xl font-extrabold tabular-nums text-brand-text">
                <span x-data x-contar>{{ $avance }}</span><span class="text-xl font-semibold text-brand-text-secondary">%</span>
            </p>
            <div class="mt-4 h-2.5 overflow-hidden rounded-full bg-brand-bg">
                <div class="barra-crece h-full rounded-full bg-brand-dark" style="--i: 3; width: {{ $avance }}%; transform-origin: left; animation-name: crecer-ancho"></div>
            </div>
            <div class="mt-5 flex items-center justify-between text-sm">
                <span class="text-brand-text-secondary">Entregaron</span>
                <span class="font-semibold tabular-nums text-brand-text">{{ $entregaron }} de {{ $totalActivos }}</span>
            </div>
            <div class="mt-2 flex items-center justify-between text-sm">
                <span class="text-brand-text-secondary">Sin entregar</span>
                <span @class(['font-semibold tabular-nums', 'text-brand-amber-text' => $proveedoresSinEntregar > 0, 'text-brand-dark' => $proveedoresSinEntregar === 0])>{{ $proveedoresSinEntregar }}</span>
            </div>
        </x-card>
    </div>

    <x-card>
        <h3 class="font-display text-base font-bold text-brand-dark">Entregas recientes</h3>
        <div class="mt-4">
            <x-table>
                <x-slot:head>
                    <tr>
                        <th class="px-4 py-3">Fecha</th>
                        <th class="px-4 py-3">Proveedor</th>
                        <th class="px-4 py-3">Centro</th>
                        <th class="px-4 py-3">Litros</th>
                        <th class="px-4 py-3">Estado</th>
                    </tr>
                </x-slot:head>
                @forelse ($entregasRecientes as $entrega)
                    <tr wire:key="entrega-{{ $entrega->id }}">
                        <td class="px-4 py-3 text-brand-text/70">{{ $entrega->fecha->format('d/m/Y') }}</td>
                        <td class="px-4 py-3 font-medium text-brand-text">{{ $entrega->proveedor?->nombre }}</td>
                        <td class="px-4 py-3 text-brand-text/70">{{ $entrega->centroAcopio?->nombre }}</td>
                        <td class="px-4 py-3 tabular-nums text-brand-text/70">{{ number_format($entrega->volumen_litros, 1) }} L</td>
                        <td class="px-4 py-3">
                            <x-badge :color="match($entrega->estado_tipo) {
                                'Aceptada', 'Liquidada', 'EnTransitoAPlanta' => 'success',
                                'Rechazada' => 'danger',
                                'Cancelada', 'NoRecogida' => 'neutral',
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
                                title="Sin entregas todavía hoy"
                                description="En cuanto un acopiador registre una entrega desde la app móvil (o la cargues aquí), aparecerá en esta lista con su proveedor, centro de acopio, volumen y estado."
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
