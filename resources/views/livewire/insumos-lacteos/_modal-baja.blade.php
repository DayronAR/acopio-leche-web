{{--
    Modal "Dar de baja": pide confirmación con el nombre del insumo (RN de este proyecto: nunca
    un simple wire:confirm del navegador para esta acción). Si el insumo tiene stock > 0, el caso
    de uso responde con ConfirmacionStockRequeridaException la primera vez — acá se muestra la
    cantidad exacta y se exige un checkbox aparte antes de reintentar con confirmarBajaConStock.
    Si está en una receta activa, el bloqueo es duro: no hay checkbox que lo sortee.
--}}
<x-modal nombre="baja-insumo" :abierto="$abierto" titulo="Dar de baja insumo" cerrar="cancelarBaja">
    <div class="space-y-4">
        <p class="text-sm text-brand-text/60">
            ¿Confirmas dar de baja a <span class="font-semibold text-brand-text">{{ $nombreInsumoParaBaja }}</span>?
            Dejará de poder usarse en recetas y producciones nuevas, pero seguirá viéndose en su historial.
        </p>

        @if ($errorBaja)
            <div class="rounded-xl bg-brand-red-soft px-4 py-3 text-sm font-medium text-brand-red">
                {{ $errorBaja }}
            </div>
        @endif

        @if ($mensajeStockBaja)
            <div class="space-y-2 rounded-xl bg-brand-amber-soft px-4 py-3 text-sm text-brand-amber-text">
                <p>{{ $mensajeStockBaja }}</p>
                <label class="flex items-center gap-2 font-medium">
                    <input type="checkbox" wire:model="confirmarBajaConStock" class="rounded border-brand-amber-text/40">
                    Confirmo la baja de todas formas
                </label>
            </div>
        @endif
    </div>

    <x-slot:acciones>
        @if (! $errorBaja)
            @if ($mensajeStockBaja && ! $confirmarBajaConStock)
                <x-button type="button" variant="danger" disabled>Dar de baja</x-button>
            @else
                <x-button type="button" variant="danger" wire:click="confirmarBaja">Dar de baja</x-button>
            @endif
        @endif
        <x-button type="button" variant="secondary" wire:click="cancelarBaja">
            {{ $errorBaja ? 'Cerrar' : 'Cancelar' }}
        </x-button>
    </x-slot:acciones>
</x-modal>
