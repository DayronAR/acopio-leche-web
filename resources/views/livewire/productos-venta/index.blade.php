<div class="space-y-6">
    <div class="rounded-2xl border border-dashed border-brand-amber/50 bg-brand-amber/10 px-4 py-3 text-sm text-brand-amber-text">
        Todo producto de venta sale de una receta. El precio se configura desde la Ficha técnica de cada receta.
    </div>

    <x-table>
        <x-slot:head>
            <tr>
                <th class="px-4 py-3">Producto</th>
                <th class="px-4 py-3">Receta</th>
                <th class="px-4 py-3">Stock</th>
                <th class="px-4 py-3">Precio unitario</th>
                <th class="px-4 py-3">Precio mayorista</th>
                <th class="px-4 py-3">Estado</th>
            </tr>
        </x-slot:head>
        @forelse ($productos as $producto)
            <tr wire:key="producto-venta-{{ $producto->id }}">
                <td class="px-4 py-3 font-medium text-brand-text">{{ $producto->nombre }}</td>
                <td class="px-4 py-3 text-brand-text/70">
                    <a href="{{ route('recetas.ficha', $producto->receta_id) }}" wire:navigate class="font-semibold text-brand-medium hover:underline">{{ $producto->receta?->nombre_producto }}</a>
                </td>
                <td class="px-4 py-3 text-brand-text/70">{{ $producto->stock_propio }} {{ $producto->unidad_medida->abreviatura() }}</td>
                <td class="px-4 py-3 text-brand-text/70">{{ $producto->precio_unitario !== null ? 'S/ '.number_format($producto->precio_unitario, 2) : '—' }}</td>
                <td class="px-4 py-3 text-brand-text/70">{{ $producto->precio_mayorista !== null ? 'S/ '.number_format($producto->precio_mayorista, 2) : '—' }}</td>
                <td class="px-4 py-3">
                    <x-badge :color="$producto->estado->value === 'CONFIGURADO' ? 'success' : 'pending'">{{ $producto->estado->etiqueta() }}</x-badge>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="px-4 py-10 text-center text-brand-text/50">
                    Sin productos de venta todavía — se crean al configurar el precio desde la Ficha de una receta.
                </td>
            </tr>
        @endforelse
    </x-table>
</div>
