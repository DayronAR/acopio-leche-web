<div class="space-y-6">
    <x-card>
        <div class="flex flex-wrap items-end gap-4">
            <div>
                <label class="mb-1.5 block text-sm font-medium text-brand-text">Categoría</label>
                <select wire:model.live="tipo" class="rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                    <option value="cancelaciones">Cancelaciones de entregas</option>
                    <option value="precios">Cambios de precio</option>
                    <option value="pagos">Pagos registrados</option>
                    <option value="sanciones">Sanciones aplicadas</option>
                    <option value="insumos">Baja/reactivación de insumos</option>
                    <option value="ventas">Ventas</option>
                    <option value="compras">Compras</option>
                    <option value="ajustes-inventario">Ajustes de inventario</option>
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-brand-text">Desde</label>
                <input type="date" wire:model.live="desde" class="rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-brand-text">Hasta</label>
                <input type="date" wire:model.live="hasta" class="rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
            </div>
        </div>
    </x-card>

    @if ($tipo === 'cancelaciones')
        <div class="rounded-2xl border border-dashed border-brand-amber/50 bg-brand-amber/10 px-4 py-3 text-sm text-brand-amber-text">
            Las cancelaciones se registran desde la app móvil (regla antifraude: solo si la entrega está pendiente y sin análisis).
        </div>
        <x-table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3">Fecha y hora</th>
                    <th class="px-4 py-3">Proveedor</th>
                    <th class="px-4 py-3">Motivo</th>
                    <th class="px-4 py-3">Cancelada por</th>
                </tr>
            </x-slot:head>
            @forelse ($registros as $entrega)
                <tr wire:key="cancelacion-{{ $entrega->id }}">
                    <td class="px-4 py-3 text-brand-text/70">{{ $entrega->estado_cancelacion_fecha_hora->format('d/m/Y H:i') }}</td>
                    <td class="px-4 py-3 font-medium text-brand-text">{{ $entrega->proveedor?->nombre }}</td>
                    <td class="px-4 py-3 text-brand-text/70">{{ $entrega->estado_cancelacion_motivo }}</td>
                    <td class="px-4 py-3 text-brand-text/70">{{ $entrega->estadoCancelacionPor?->nombre_completo ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-10 text-center text-brand-text/50">Sin cancelaciones en este rango.</td></tr>
            @endforelse
        </x-table>
    @elseif ($tipo === 'precios')
        <x-table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3">Última modificación</th>
                    <th class="px-4 py-3">Temporada</th>
                    <th class="px-4 py-3">Precio / litro</th>
                    <th class="px-4 py-3">Modificado por</th>
                </tr>
            </x-slot:head>
            @forelse ($registros as $precio)
                <tr wire:key="precio-{{ $precio->id }}">
                    <td class="px-4 py-3 text-brand-text/70">{{ $precio->updated_at->format('d/m/Y H:i') }}</td>
                    <td class="px-4 py-3 font-medium text-brand-text">{{ $precio->nombre_temporada }}</td>
                    <td class="px-4 py-3 text-brand-text/70">S/ {{ number_format($precio->precio_por_litro, 3) }}</td>
                    <td class="px-4 py-3 text-brand-text/70">{{ $precio->actualizadoPorUsuario?->nombre_completo ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-10 text-center text-brand-text/50">Sin cambios de precio en este rango.</td></tr>
            @endforelse
        </x-table>
    @elseif ($tipo === 'pagos')
        <x-table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3">Fecha y hora</th>
                    <th class="px-4 py-3">Proveedor</th>
                    <th class="px-4 py-3">Monto</th>
                    <th class="px-4 py-3">Método</th>
                    <th class="px-4 py-3">Registrado por</th>
                </tr>
            </x-slot:head>
            @forelse ($registros as $pago)
                <tr wire:key="pago-{{ $pago->id }}">
                    <td class="px-4 py-3 text-brand-text/70">{{ $pago->fecha_hora->format('d/m/Y H:i') }}</td>
                    <td class="px-4 py-3 font-medium text-brand-text">{{ $pago->proveedor?->nombre }}</td>
                    <td class="px-4 py-3 font-display font-bold text-brand-dark">S/ {{ number_format($pago->monto, 2) }}</td>
                    <td class="px-4 py-3 text-brand-text/70">{{ $pago->metodo_pago }}</td>
                    <td class="px-4 py-3 text-brand-text/70">{{ $pago->encargado?->nombre_completo ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-10 text-center text-brand-text/50">Sin pagos registrados en este rango.</td></tr>
            @endforelse
        </x-table>
    @elseif ($tipo === 'insumos')
        <x-table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3">Fecha y hora</th>
                    <th class="px-4 py-3">Insumo</th>
                    <th class="px-4 py-3">Evento</th>
                    <th class="px-4 py-3">Usuario</th>
                </tr>
            </x-slot:head>
            @forelse ($registros as $evento)
                <tr wire:key="evento-insumo-{{ $evento->id }}">
                    <td class="px-4 py-3 text-brand-text/70">{{ $evento->fecha->format('d/m/Y H:i') }}</td>
                    <td class="px-4 py-3 font-medium text-brand-text">{{ $evento->insumo?->nombre_insumo }}</td>
                    <td class="px-4 py-3">
                        <x-badge :color="$evento->tipo === \App\Domain\Enums\TipoEventoInsumo::BAJA ? 'danger' : 'success'">
                            {{ $evento->tipo->etiqueta() }}
                        </x-badge>
                    </td>
                    <td class="px-4 py-3 text-brand-text/70">{{ $evento->usuario?->nombre_completo ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-10 text-center text-brand-text/50">Sin bajas ni reactivaciones de insumos en este rango.</td></tr>
            @endforelse
        </x-table>
    @elseif ($tipo === 'ventas')
        <x-table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3">Fecha</th>
                    <th class="px-4 py-3">Cliente</th>
                    <th class="px-4 py-3">Total</th>
                    <th class="px-4 py-3">Registrada por</th>
                    <th class="px-4 py-3">Estado</th>
                </tr>
            </x-slot:head>
            @forelse ($registros as $venta)
                <tr wire:key="venta-{{ $venta->id }}">
                    <td class="px-4 py-3 text-brand-text/70">{{ $venta->fecha->format('d/m/Y H:i') }}</td>
                    <td class="px-4 py-3 font-medium text-brand-text">{{ $venta->nombre_cliente ?? 'Cliente varios' }}</td>
                    <td class="px-4 py-3 text-brand-text/70">S/ {{ number_format($venta->total, 2) }}</td>
                    <td class="px-4 py-3 text-brand-text/70">{{ $venta->usuario?->nombre_completo ?? '—' }}</td>
                    <td class="px-4 py-3">
                        <x-badge :color="$venta->anulada ? 'danger' : 'success'">{{ $venta->anulada ? 'Anulada' : 'Vigente' }}</x-badge>
                        @if ($venta->anulada)
                            <p class="mt-1 text-xs text-brand-text/50">
                                {{ $venta->motivo_anulacion }} — {{ $venta->usuarioAnulacion?->nombre_completo ?? '—' }},
                                {{ $venta->fecha_anulacion?->format('d/m/Y H:i') }}
                            </p>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-10 text-center text-brand-text/50">Sin ventas en este rango.</td></tr>
            @endforelse
        </x-table>
    @elseif ($tipo === 'compras')
        <x-table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3">Fecha</th>
                    <th class="px-4 py-3">Comprobante</th>
                    <th class="px-4 py-3">Total</th>
                    <th class="px-4 py-3">Registrada por</th>
                    <th class="px-4 py-3">Estado</th>
                </tr>
            </x-slot:head>
            @forelse ($registros as $compra)
                <tr wire:key="compra-{{ $compra->id }}">
                    <td class="px-4 py-3 text-brand-text/70">{{ $compra->fecha->format('d/m/Y H:i') }}</td>
                    <td class="px-4 py-3 font-medium text-brand-text">{{ $compra->numero_comprobante }}</td>
                    <td class="px-4 py-3 text-brand-text/70">S/ {{ number_format($compra->lineas->sum('subtotal'), 2) }}</td>
                    <td class="px-4 py-3 text-brand-text/70">{{ $compra->usuario?->nombre_completo ?? '—' }}</td>
                    <td class="px-4 py-3">
                        <x-badge :color="$compra->anulada ? 'danger' : 'success'">{{ $compra->anulada ? 'Anulada' : 'Vigente' }}</x-badge>
                        @if ($compra->anulada)
                            <p class="mt-1 text-xs text-brand-text/50">
                                {{ $compra->motivo_anulacion }} — {{ $compra->usuarioAnulacion?->nombre_completo ?? '—' }},
                                {{ $compra->fecha_anulacion?->format('d/m/Y H:i') }}
                            </p>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-10 text-center text-brand-text/50">Sin compras en este rango.</td></tr>
            @endforelse
        </x-table>
    @elseif ($tipo === 'ajustes-inventario')
        <x-table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3">Fecha y hora</th>
                    <th class="px-4 py-3">Insumo</th>
                    <th class="px-4 py-3">Tipo</th>
                    <th class="px-4 py-3">Cantidad</th>
                    <th class="px-4 py-3">Motivo</th>
                    <th class="px-4 py-3">Usuario</th>
                </tr>
            </x-slot:head>
            @forelse ($registros as $ajuste)
                <tr wire:key="ajuste-{{ $ajuste->id }}">
                    <td class="px-4 py-3 text-brand-text/70">{{ $ajuste->fecha->format('d/m/Y H:i') }}</td>
                    <td class="px-4 py-3 font-medium text-brand-text">{{ $ajuste->insumo?->nombre_insumo }}</td>
                    <td class="px-4 py-3"><x-badge color="pending">{{ $ajuste->tipo_ajuste?->etiqueta() }}</x-badge></td>
                    <td class="px-4 py-3 text-brand-text/70">{{ $ajuste->ajuste_es_incremento ? '+' : '−' }}{{ number_format($ajuste->cantidad, 4) }}</td>
                    <td class="px-4 py-3 text-brand-text/70">{{ $ajuste->motivo_ajuste }}</td>
                    <td class="px-4 py-3 text-brand-text/70">{{ $ajuste->usuarioAjuste?->nombre_completo ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-10 text-center text-brand-text/50">Sin ajustes de inventario en este rango.</td></tr>
            @endforelse
        </x-table>
    @else
        <div class="rounded-2xl border border-dashed border-brand-amber/50 bg-brand-amber/10 px-4 py-3 text-sm text-brand-amber-text">
            Las sanciones se aplican automáticamente al registrar un análisis de calidad con adulteración — no hay una persona que las "aplique" a mano.
        </div>
        <x-table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3">Fecha</th>
                    <th class="px-4 py-3">Proveedor</th>
                    <th class="px-4 py-3">Tipo</th>
                    <th class="px-4 py-3">Multa</th>
                    <th class="px-4 py-3">Aplicada por</th>
                </tr>
            </x-slot:head>
            @forelse ($registros as $sancion)
                <tr wire:key="sancion-{{ $sancion->id }}">
                    <td class="px-4 py-3 text-brand-text/70">{{ $sancion->fecha->format('d/m/Y') }}</td>
                    <td class="px-4 py-3 font-medium text-brand-text">{{ $sancion->proveedor?->nombre }}</td>
                    <td class="px-4 py-3">
                        <x-badge :color="$sancion->tipo === 'RETIRO_POR_ADULTERACION' ? 'danger' : 'pending'">
                            {{ $sancion->tipo === 'RETIRO_POR_ADULTERACION' ? 'Retiro del padrón' : 'Reducción de precio semanal' }}
                        </x-badge>
                    </td>
                    <td class="px-4 py-3 text-brand-text/70">{{ $sancion->monto_multa ? 'S/ '.number_format($sancion->monto_multa, 2) : '—' }}</td>
                    <td class="px-4 py-3 text-brand-text/50">Sistema (evaluación automática)</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-10 text-center text-brand-text/50">Sin sanciones aplicadas en este rango.</td></tr>
            @endforelse
        </x-table>
    @endif
</div>
