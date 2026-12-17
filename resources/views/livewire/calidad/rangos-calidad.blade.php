<div class="max-w-3xl space-y-6">
    <div class="rounded-2xl border border-dashed border-brand-amber/50 bg-brand-amber/10 px-4 py-3 text-sm text-brand-amber-text">
        Estos son los rangos que usará el rechazo automático de calidad (Fase 4). Los valores
        precargados son los mismos "de ejemplo" que trae hoy la app móvil en su código —
        pendientes de confirmar con el interesado o el laboratorio de planta — y ya se pueden
        ajustar desde aquí sin tocar código.
    </div>

    @if (session('mensaje'))
        <div class="rounded-2xl bg-brand-medium/10 px-4 py-3 text-sm font-medium text-brand-medium">
            {{ session('mensaje') }}
        </div>
    @endif

    <x-card>
        <form wire:submit="guardar" class="space-y-4">
            <x-table>
                <x-slot:head>
                    <tr>
                        <th class="px-4 py-3">Parámetro</th>
                        <th class="px-4 py-3">Mínimo</th>
                        <th class="px-4 py-3">Máximo</th>
                    </tr>
                </x-slot:head>
                @foreach ($parametros as $parametro)
                    <tr wire:key="parametro-{{ $parametro->value }}">
                        <td class="px-4 py-3 font-medium text-brand-text">{{ $parametro->etiqueta() }}</td>
                        <td class="px-4 py-3">
                            <input
                                type="number" step="0.001"
                                wire:model="filas.{{ $parametro->value }}.rangoMin"
                                class="w-32 rounded-lg border border-brand-text/15 px-2.5 py-1.5 text-sm focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40"
                            >
                            @error("filas.{$parametro->value}.rangoMin")
                                <p class="mt-1 text-xs font-medium text-brand-red">{{ $message }}</p>
                            @enderror
                        </td>
                        <td class="px-4 py-3">
                            <input
                                type="number" step="0.001"
                                wire:model="filas.{{ $parametro->value }}.rangoMax"
                                class="w-32 rounded-lg border border-brand-text/15 px-2.5 py-1.5 text-sm focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40"
                            >
                            @error("filas.{$parametro->value}.rangoMax")
                                <p class="mt-1 text-xs font-medium text-brand-red">{{ $message }}</p>
                            @enderror
                        </td>
                    </tr>
                @endforeach
            </x-table>

            <x-button type="submit" variant="primary">Guardar rangos</x-button>
        </form>
    </x-card>
</div>
