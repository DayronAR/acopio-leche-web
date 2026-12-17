<div class="space-y-6">
    @if (session('mensaje'))
        <div class="rounded-2xl bg-brand-medium/10 px-4 py-3 text-sm font-medium text-brand-medium">
            {{ session('mensaje') }}
        </div>
    @endif

    @if (count($errores) > 0)
        <div class="rounded-2xl border border-brand-red/30 bg-brand-red/5 px-4 py-3 text-sm text-brand-red">
            <p class="font-semibold">No se pudieron generar {{ count($errores) }} liquidación(es):</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach ($errores as $error)
                    <li>{{ $error['error'] }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <button type="button" wire:click="semanaAnterior" class="rounded-lg border border-brand-text/15 p-2 hover:bg-brand-light" aria-label="Semana anterior">←</button>
            <div class="text-center">
                <p class="text-sm font-semibold text-brand-text">{{ $inicio->format('d/m/Y') }} – {{ $fin->format('d/m/Y') }}</p>
                <p class="text-xs text-brand-text/50">Jueves a miércoles</p>
            </div>
            <button type="button" wire:click="semanaSiguiente" class="rounded-lg border border-brand-text/15 p-2 hover:bg-brand-light" aria-label="Semana siguiente">→</button>
        </div>
        <x-button variant="primary" wire:click="generar">Generar liquidaciones de esta semana</x-button>
    </div>

    <x-table>
        <x-slot:head>
            <tr>
                <th class="px-4 py-3">Proveedor</th>
                <th class="px-4 py-3">Litros aceptados</th>
                <th class="px-4 py-3">Monto</th>
                <th class="px-4 py-3">Sanción pendiente</th>
                <th class="px-4 py-3">Fecha de pago</th>
                <th class="px-4 py-3">Estado</th>
            </tr>
        </x-slot:head>
        @forelse ($liquidaciones as $liquidacion)
            <tr wire:key="liquidacion-{{ $liquidacion->id }}">
                <td class="px-4 py-3 font-medium text-brand-text">{{ $liquidacion->proveedor?->nombre }}</td>
                <td class="px-4 py-3 text-brand-text/70">{{ number_format($liquidacion->litros_aceptados, 1) }} L</td>
                <td class="px-4 py-3 font-display font-bold text-brand-dark">S/ {{ number_format($liquidacion->monto_final, 2) }}</td>
                <td class="px-4 py-3">
                    @if ($liquidacion->tiene_sancion_pendiente_de_monto)
                        <x-badge color="pending">Sí — ver ficha del proveedor</x-badge>
                    @else
                        <span class="text-brand-text/40">—</span>
                    @endif
                </td>
                <td class="px-4 py-3 text-brand-text/70">{{ $liquidacion->fecha_pago->format('d/m/Y') }}</td>
                <td class="px-4 py-3">
                    <x-badge :color="$liquidacion->pagos->isNotEmpty() ? 'success' : 'pending'">
                        {{ $liquidacion->pagos->isNotEmpty() ? 'Pagado' : 'Pendiente de pago' }}
                    </x-badge>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6">
                    <x-empty-state
                        title="Aún no generas liquidaciones para esta semana"
                        description="Usa el botón de arriba para calcular el monto a pagar a cada proveedor según los litros aceptados y el precio vigente."
                        actionLabel="Generar liquidaciones de esta semana"
                        actionWire="generar"
                    >
                        <x-slot:icon>
                            <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="12" x2="12" y1="2" y2="22" />
                                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />
                            </svg>
                        </x-slot:icon>
                    </x-empty-state>
                </td>
            </tr>
        @endforelse
    </x-table>
</div>
