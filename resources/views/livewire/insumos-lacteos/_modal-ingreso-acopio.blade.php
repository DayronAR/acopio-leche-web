{{--
    Modal "Ingreso desde acopio", compartido por Index y Ficha (mismos nombres de
    acción/propiedad en ambos componentes) — SOLO para insumos de origen ACOPIO (la leche).
    Los de origen COMPRA se reponen desde la sección Compras, no aquí.
--}}
<x-modal nombre="ingreso-acopio" :abierto="$abierto" titulo="Ingreso desde acopio" cerrar="cancelarIngresoAcopio">
    <p class="text-sm text-brand-text/60">{{ $nombreInsumo }} — suma al stock y reemplaza el precio vigente.</p>

    <form wire:submit="registrarIngresoAcopio" id="modal-ingreso-acopio-form" class="mt-4 space-y-4">
        <div class="grid grid-cols-2 gap-4">
            <x-input label="Cantidad" type="number" step="0.01" wire:model="cantidadIngresoAcopio" :error="$errors->first('cantidadIngresoAcopio')" />
            <x-input label="Precio unitario (S/)" type="number" step="0.01" wire:model="precioUnitarioIngresoAcopio" :error="$errors->first('precioUnitarioIngresoAcopio')" />
        </div>

        <div class="rounded-2xl bg-brand-bg px-4 py-3">
            <p class="text-xs font-medium text-brand-text-secondary">Fecha</p>
            <p class="mt-0.5 font-semibold text-brand-text">Hoy, {{ now()->format('d/m/Y') }}</p>
        </div>
        <x-input label="Notas (opcional)" type="text" wire:model="notasIngresoAcopio" placeholder="Detalle del acopio…" :error="$errors->first('notasIngresoAcopio')" />
    </form>

    <x-slot:acciones>
        <x-button type="submit" form="modal-ingreso-acopio-form" variant="primary">Registrar</x-button>
        <x-button type="button" variant="secondary" wire:click="cancelarIngresoAcopio">Cancelar</x-button>
    </x-slot:acciones>
</x-modal>
