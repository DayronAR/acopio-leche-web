<div class="space-y-6">
    @if (session('mensaje'))
        <div class="rounded-2xl bg-brand-medium/10 px-4 py-3 text-sm font-medium text-brand-medium">
            {{ session('mensaje') }}
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <select wire:model.live="vista" class="rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
            <option value="pendientes">Pendientes ({{ $pendientes }})</option>
            <option value="todos">Todos los reclamos</option>
        </select>
        <p class="text-sm text-brand-text/60">Los productores los envían desde la app.</p>
    </div>

    <x-table>
        <x-slot:head>
            <tr>
                <th class="px-4 py-3">Fecha</th>
                <th class="px-4 py-3">Productor</th>
                <th class="px-4 py-3">Motivo</th>
                <th class="px-4 py-3">Sobre</th>
                <th class="px-4 py-3">Estado</th>
                <th class="px-4 py-3"></th>
            </tr>
        </x-slot:head>
        @forelse ($reclamos as $reclamo)
            <tr wire:key="reclamo-{{ $reclamo->id }}">
                <td class="px-4 py-3 text-brand-text/70">{{ $reclamo->fecha->format('d/m/Y H:i') }}</td>
                <td class="px-4 py-3 font-medium text-brand-text">{{ $reclamo->proveedor?->nombre }}</td>
                <td class="px-4 py-3 text-brand-text/70">
                    {{ $reclamo->tipo->etiqueta() }}
                    @if ($reclamo->litros_reclamados !== null)
                        <span class="block text-xs">{{ number_format($reclamo->litros_registrados, 1) }} L registrados → dice {{ number_format($reclamo->litros_reclamados, 1) }} L</span>
                    @endif
                </td>
                <td class="px-4 py-3 text-brand-text/70">
                    @if ($reclamo->entrega)
                        Entrega del {{ $reclamo->entrega->fecha->format('d/m/Y') }}
                    @elseif ($reclamo->liquidacion)
                        Liquidación semana {{ $reclamo->liquidacion->semana_inicio->format('d/m/Y') }}
                    @endif
                </td>
                <td class="px-4 py-3">
                    <x-badge :color="match ($reclamo->estado->value) { 'ACEPTADO' => 'success', 'RECHAZADO' => 'danger', default => 'pending' }">
                        {{ $reclamo->estado->etiqueta() }}
                    </x-badge>
                </td>
                <td class="px-4 py-3 text-right">
                    <x-button type="button" variant="secondary" wire:click="abrir('{{ $reclamo->id }}')">
                        {{ $reclamo->estado->value === 'PENDIENTE' ? 'Revisar' : 'Ver' }}
                    </x-button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6">
                    <x-empty-state
                        :title="$vista === 'pendientes' ? 'Sin reclamos pendientes' : 'Sin reclamos todavía'"
                        description="Aquí aparecerán los reclamos que los productores envían desde la app (litros mal registrados, calidad o pagos)."
                    >
                        <x-slot:icon>
                            <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                            </svg>
                        </x-slot:icon>
                    </x-empty-state>
                </td>
            </tr>
        @endforelse
    </x-table>

    {{ $reclamos->links() }}

    @if ($abierto)
        <x-modal nombre="reclamo-detalle" :abierto="true" :titulo="'Reclamo de '.$abierto->proveedor?->nombre" cerrar="cerrar">
            <div class="space-y-4 text-sm text-brand-text">
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge color="neutral">{{ $abierto->tipo->etiqueta() }}</x-badge>
                    <x-badge :color="match ($abierto->estado->value) { 'ACEPTADO' => 'success', 'RECHAZADO' => 'danger', default => 'pending' }">{{ $abierto->estado->etiqueta() }}</x-badge>
                    <span class="text-brand-text/60">Enviado el {{ $abierto->fecha->format('d/m/Y H:i') }}</span>
                </div>

                @if ($abierto->entrega)
                    <p>
                        <span class="font-semibold">Entrega:</span>
                        {{ $abierto->entrega->fecha->format('d/m/Y') }} · {{ $abierto->entrega->turno->value }} ·
                        hoy registrada con {{ number_format((float) $abierto->entrega->volumen_litros, 2) }} L
                    </p>
                @elseif ($abierto->liquidacion)
                    <p>
                        <span class="font-semibold">Liquidación:</span>
                        semana del {{ $abierto->liquidacion->semana_inicio->format('d/m/Y') }} ·
                        {{ number_format((float) $abierto->liquidacion->litros_aceptados, 1) }} L · S/ {{ number_format((float) $abierto->liquidacion->monto_final, 2) }}
                    </p>
                @endif

                @if ($abierto->litros_reclamados !== null)
                    <div class="rounded-2xl bg-brand-amber-soft px-4 py-3">
                        Registrado: <strong>{{ number_format($abierto->litros_registrados, 2) }} L</strong> ·
                        El productor dice: <strong>{{ number_format($abierto->litros_reclamados, 2) }} L</strong>
                        @if ($abierto->estado->value === 'PENDIENTE')
                            <span class="block text-xs text-brand-text/70">Si lo aceptas, la entrega queda con {{ number_format($abierto->litros_reclamados, 2) }} L y se recalcula la liquidación de esa semana si todavía no se pagó.</span>
                        @endif
                    </div>
                @endif

                <div>
                    <p class="font-semibold">Justificación</p>
                    <p class="whitespace-pre-line text-brand-text/80">{{ $abierto->justificacion }}</p>
                </div>

                @if ($abierto->foto_ruta)
                    <a href="{{ route('reclamos.foto', $abierto->id) }}" target="_blank" class="block">
                        <img src="{{ route('reclamos.foto', $abierto->id) }}" alt="Evidencia del reclamo" class="max-h-72 rounded-2xl border border-brand-text/10">
                    </a>
                @endif

                @if ($abierto->estado->value === 'PENDIENTE')
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-brand-text">Respuesta para el productor</label>
                        <textarea wire:model="respuesta" rows="3" class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40" placeholder="Ej.: Revisamos el ticket del acopiador y tienes razón, se corrigió."></textarea>
                        @error('respuesta') <p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p> @enderror
                    </div>
                @else
                    <div class="rounded-2xl bg-brand-text/5 px-4 py-3">
                        <p class="font-semibold">Respuesta</p>
                        <p class="whitespace-pre-line">{{ $abierto->respuesta }}</p>
                        <p class="mt-1 text-xs text-brand-text/60">{{ $abierto->resolutor?->nombre_completo }} · {{ $abierto->resuelto_en?->format('d/m/Y H:i') }}</p>
                    </div>
                @endif
            </div>

            <x-slot:acciones>
                @if ($abierto->estado->value === 'PENDIENTE')
                    <x-button type="button" variant="primary" wire:click="aceptar">Aceptar</x-button>
                    <x-button type="button" variant="danger" wire:click="rechazar">Rechazar</x-button>
                @endif
                <x-button type="button" variant="secondary" wire:click="cerrar">Cerrar</x-button>
            </x-slot:acciones>
        </x-modal>
    @endif
</div>
