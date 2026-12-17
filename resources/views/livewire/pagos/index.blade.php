<div class="space-y-6">
    @if (session('mensaje'))
        <div class="rounded-2xl bg-brand-medium/10 px-4 py-3 text-sm font-medium text-brand-medium">
            {{ session('mensaje') }}
        </div>
    @endif

    <div class="flex items-center gap-3">
        <button type="button" wire:click="semanaAnterior" class="rounded-lg border border-brand-text/15 p-2 hover:bg-brand-light" aria-label="Semana anterior">←</button>
        <div class="text-center">
            <p class="text-sm font-semibold text-brand-text">{{ $inicio->format('d/m/Y') }} – {{ $fin->format('d/m/Y') }}</p>
            <p class="text-xs text-brand-text/50">Jueves a miércoles</p>
        </div>
        <button type="button" wire:click="semanaSiguiente" class="rounded-lg border border-brand-text/15 p-2 hover:bg-brand-light" aria-label="Semana siguiente">→</button>
    </div>

    <x-table>
        <x-slot:head>
            <tr>
                <th class="px-4 py-3">Proveedor</th>
                <th class="px-4 py-3">Monto a pagar</th>
                <th class="px-4 py-3">Fecha de pago</th>
                <th class="px-4 py-3">Estado</th>
                <th class="px-4 py-3"></th>
            </tr>
        </x-slot:head>
        @forelse ($liquidaciones as $liquidacion)
            <tr wire:key="liq-{{ $liquidacion->id }}">
                <td class="px-4 py-3 font-medium text-brand-text">
                    {{ $liquidacion->proveedor?->nombre }}
                    @if (! $liquidacion->proveedor?->activo)
                        <x-badge color="danger">Retirado</x-badge>
                    @endif
                </td>
                <td class="px-4 py-3 font-display font-bold text-brand-dark">S/ {{ number_format($liquidacion->monto_final, 2) }}</td>
                <td class="px-4 py-3 text-brand-text/70">{{ $liquidacion->fecha_pago->format('d/m/Y') }}</td>
                <td class="px-4 py-3">
                    <x-badge :color="$liquidacion->pagos->isNotEmpty() ? 'success' : 'pending'">
                        {{ $liquidacion->pagos->isNotEmpty() ? 'Pagado' : 'Pendiente' }}
                    </x-badge>
                </td>
                <td class="px-4 py-3 text-right">
                    @if ($liquidacion->pagos->isEmpty())
                        <button type="button" wire:click="prepararPago('{{ $liquidacion->id }}')" class="accion accion-verde">
                            <x-icono nombre="billete" clase="size-3.5" />Registrar pago
                        </button>
                    @else
                        <span class="text-xs text-brand-text/50">{{ $liquidacion->pagos->first()->fecha_hora->format('d/m/Y H:i') }}</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    <x-empty-state
                        title="Sin liquidaciones pendientes esta semana"
                        description="Cuando el administrador genere las liquidaciones de la semana, aparecerán aquí para que registres el pago a cada proveedor."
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

    <x-modal nombre="registrar-pago" :abierto="(bool) $liquidacionSeleccionadaId" titulo="Registrar pago" cerrar="cancelarPago">
        <form wire:submit="registrarPago" id="modal-registrar-pago-form" class="space-y-4">
            <x-input label="Monto (S/)" type="number" step="0.01" wire:model="monto" :error="$errors->first('monto')" />

            <div>
                <label class="mb-1.5 block text-sm font-medium text-brand-text">Método de pago</label>
                <select wire:model="metodoPago" class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                    <option value="EFECTIVO">Efectivo</option>
                    <option value="DEPOSITO">Depósito</option>
                </select>
            </div>

            <x-input label="Notas (opcional)" type="text" wire:model="notas" placeholder="Constancia entregada en mano" :error="$errors->first('notas')" />
        </form>

        <x-slot:acciones>
            <x-button type="submit" form="modal-registrar-pago-form" variant="primary">Confirmar pago</x-button>
            <x-button type="button" variant="secondary" wire:click="cancelarPago">Cancelar</x-button>
        </x-slot:acciones>
    </x-modal>
</div>
