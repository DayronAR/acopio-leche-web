{{--
    Modal "Anular venta": motivo obligatorio (nunca un simple wire:confirm del navegador para
    esta acción — mismo criterio que dar de baja un insumo). El usuario autenticado y la fecha
    los pone AnularVenta con Auth::id(), sin fallback.
--}}
<x-modal nombre="anular-venta" :abierto="$abierto" titulo="Anular venta" cerrar="cancelarAnular">
    <p class="text-sm text-brand-text/60">
        Se repondrá el stock de todos los productos de esta venta. Indica el motivo de la anulación.
    </p>

    <div class="mt-4">
        <label class="mb-1.5 block text-sm font-medium text-brand-text">Motivo</label>
        <textarea
            wire:model="motivoAnulacion"
            rows="3"
            class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40"
            placeholder="Ej. el cliente devolvió el producto"
        ></textarea>
        @error('motivoAnulacion')
            <p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>
        @enderror
    </div>

    <x-slot:acciones>
        <x-button type="button" variant="danger" wire:click="confirmarAnular">Anular venta</x-button>
        <x-button type="button" variant="secondary" wire:click="cancelarAnular">Cancelar</x-button>
    </x-slot:acciones>
</x-modal>
