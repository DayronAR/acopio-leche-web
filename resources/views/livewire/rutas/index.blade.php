<div class="space-y-6">
    @if (session('mensaje'))
        <div class="rounded-2xl bg-brand-medium/10 px-4 py-3 text-sm font-medium text-brand-medium">
            {{ session('mensaje') }}
        </div>
    @endif

    <div class="flex items-center justify-between">
        <p class="text-sm text-brand-text/60">{{ $rutas->count() }} ruta(s) registradas.</p>
        <x-button type="button" variant="primary" wire:click="nuevo">+ Nueva ruta</x-button>
    </div>

    <x-table>
        <x-slot:head>
            <tr>
                <th class="px-4 py-3">Fecha</th>
                <th class="px-4 py-3">Nombre</th>
                <th class="px-4 py-3">Acopiador</th>
                <th class="px-4 py-3">Centro de sector</th>
                <th class="px-4 py-3">Paradas</th>
                <th class="px-4 py-3">Estado</th>
                <th class="px-4 py-3"></th>
            </tr>
        </x-slot:head>
        @forelse ($rutas as $ruta)
            <tr wire:key="ruta-{{ $ruta->id }}">
                <td class="px-4 py-3 text-brand-text/70">{{ $ruta->fecha->format('d/m/Y') }}</td>
                <td class="px-4 py-3 font-medium text-brand-text">{{ $ruta->nombre }}</td>
                <td class="px-4 py-3 text-brand-text/70">{{ $ruta->acopiador?->nombre }}</td>
                <td class="px-4 py-3 text-brand-text/70">{{ $ruta->centroSector?->nombre }}</td>
                <td class="px-4 py-3 text-brand-text/70">{{ $ruta->paradas->count() }}</td>
                <td class="px-4 py-3">
                    <x-badge :color="$ruta->estado->value === 'FINALIZADA' ? 'success' : 'pending'">{{ $ruta->estado->etiqueta() }}</x-badge>
                </td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                    <button type="button" wire:click="ver('{{ $ruta->id }}')" class="accion accion-verde"><x-icono nombre="ojo" clase="size-3.5" />Ver</button>
                    <button type="button" wire:click="editar('{{ $ruta->id }}')" class="accion accion-verde ml-1.5"><x-icono nombre="lapiz" clase="size-3.5" />Editar</button>
                    @if ($ruta->estado->value === 'EN_CURSO')
                        <button type="button" wire:click="prepararCierre('{{ $ruta->id }}')" class="accion accion-verde ml-1.5">
                            <x-icono nombre="check" clase="size-3.5" />Cerrar ruta
                        </button>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7">
                    <x-empty-state
                        title="Sin rutas registradas todavía"
                        description="Crea la primera ruta para asignarle un acopiador, un centro de sector y las paradas del recorrido."
                        actionLabel="+ Nueva ruta"
                        actionWire="nuevo"
                    >
                        <x-slot:icon>
                            <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2" />
                                <path d="M15 18H9" />
                                <path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14" />
                                <circle cx="17" cy="18" r="2" />
                                <circle cx="7" cy="18" r="2" />
                            </svg>
                        </x-slot:icon>
                    </x-empty-state>
                </td>
            </tr>
        @endforelse
    </x-table>

    <x-modal
        nombre="ruta-formulario"
        :abierto="$mostrarFormulario"
        :titulo="$modoRuta === 'ver' ? 'Ver ruta' : ($rutaId ? 'Editar ruta' : 'Nueva ruta')"
        tamano="grande"
        cerrar="cancelarFormulario"
    >
        <form wire:submit="guardar" id="modal-ruta-formulario-form" class="space-y-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="sm:col-span-3">
                    <x-input label="Nombre de la ruta" type="text" wire:model="nombre" placeholder="Ruta Sector Norte - Lunes" :error="$errors->first('nombre')" :disabled="$modoRuta === 'ver'" />
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-brand-text">Acopiador</label>
                    @if ($hayAcopiadorDisponible)
                        <select wire:model="acopiadorId" @disabled($modoRuta === 'ver') class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                            <option value="">Selecciona…</option>
                            @foreach ($acopiadores as $a)
                                @if (isset($acopiadorIdsOcupados[$a->id]) && $a->id !== $acopiadorId)
                                    <option value="{{ $a->id }}" disabled>{{ $a->nombre }} — En ruta «{{ $acopiadorIdsOcupados[$a->id] }}»</option>
                                @else
                                    <option value="{{ $a->id }}">{{ $a->nombre }}</option>
                                @endif
                            @endforeach
                        </select>
                    @else
                        <p class="rounded-xl border border-dashed border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text/50">No hay acopiadores disponibles.</p>
                    @endif
                    @error('acopiadorId')<p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-brand-text">Centro de sector</label>
                    <select wire:model="centroSectorId" @disabled($modoRuta === 'ver') class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                        <option value="">Selecciona…</option>
                        @foreach ($centrosSector as $c)
                            <option value="{{ $c->id }}">{{ $c->nombre }}</option>
                        @endforeach
                    </select>
                    @error('centroSectorId')<p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>@enderror
                </div>
                <x-input label="Fecha" type="date" wire:model.live="fecha" :min="$rutaId ? null : now()->format('Y-m-d')" :error="$errors->first('fecha')" :disabled="$modoRuta === 'ver'" />
            </div>

            <div>
                <h3 class="font-display text-base font-bold text-brand-dark">Paradas (orden de visita)</h3>

                @php
                    $idsEnParadas = array_column($paradas, 'proveedorId');
                @endphp

                @if ($modoRuta !== 'ver')
                    <div class="mt-4 flex gap-2">
                        <select wire:model.live="proveedorParaAgregar" class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                            <option value="">Selecciona un proveedor para agregar…</option>
                            @foreach ($proveedores as $proveedor)
                                @continue(in_array($proveedor->id, $idsEnParadas, true))
                                @if (isset($ocupados[$proveedor->id]))
                                    <option value="{{ $proveedor->id }}" disabled>{{ $proveedor->nombre }} — {{ $ocupados[$proveedor->id] }}</option>
                                @elseif (in_array($proveedor->id, $sinUbicacion, true))
                                    <option value="{{ $proveedor->id }}" disabled>{{ $proveedor->nombre }} — Sin ubicación</option>
                                @else
                                    <option value="{{ $proveedor->id }}">{{ $proveedor->nombre }}</option>
                                @endif
                            @endforeach
                        </select>
                        <x-button type="button" variant="secondary" wire:click="agregarParada">Agregar</x-button>
                    </div>

                    @if ($proveedorParaAgregar !== '' && count($activasDelSeleccionado) > 1)
                        <div class="mt-2">
                            <label class="mb-1.5 block text-sm font-medium text-brand-text">Ubicación a visitar</label>
                            <select wire:model="ubicacionParaAgregar" class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                                @foreach ($activasDelSeleccionado as $ubicacion)
                                    <option value="{{ $ubicacion->id }}">{{ $ubicacion->nombre }}{{ $ubicacion->actual ? ' (actual)' : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    @error('proveedorParaAgregar')<p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>@enderror
                @endif

                @error('paradas')<p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>@enderror

                <ol class="mt-4 space-y-2">
                    @forelse ($paradas as $indice => $parada)
                        @php $proveedorId = $parada['proveedorId']; $ubicacion = $ubicacionesDePartadas->get($parada['ubicacionProveedorId']); @endphp
                        <li wire:key="parada-{{ $proveedorId }}" class="flex items-center gap-3 rounded-xl border border-brand-light bg-superficie px-4 py-2.5">
                            <span class="flex size-6 items-center justify-center rounded-full bg-brand-light text-xs font-bold text-brand-dark">{{ $indice + 1 }}</span>
                            <span class="flex-1 text-sm font-medium text-brand-text">
                                {{ $proveedores[$proveedorId]->nombre ?? 'Proveedor' }}
                                @if ($ubicacion !== null)
                                    <span class="block text-xs font-normal text-brand-text/50">{{ $ubicacion->nombre }}</span>
                                @endif
                            </span>
                            @if ($modoRuta !== 'ver')
                                <button type="button" wire:click="subirParada({{ $indice }})" class="text-brand-text/40 hover:text-brand-text" aria-label="Subir">↑</button>
                                <button type="button" wire:click="bajarParada({{ $indice }})" class="text-brand-text/40 hover:text-brand-text" aria-label="Bajar">↓</button>
                                @if ($rutaId !== null)
                                    <button type="button" wire:click="abrirModalMover('{{ $proveedorId }}')" class="accion accion-verde"><x-icono nombre="flechas" clase="size-3.5" />Mover a otra ruta</button>
                                @endif
                                <button type="button" wire:click="quitarParada({{ $indice }})" class="text-brand-red/70 hover:text-brand-red" aria-label="Quitar">✕</button>
                            @endif
                        </li>
                    @empty
                        <li class="rounded-xl border border-dashed border-brand-text/15 px-4 py-6 text-center text-sm text-brand-text/50">
                            Todavía no agregaste proveedores a esta ruta.
                        </li>
                    @endforelse
                </ol>

                @if ($puntosMapa !== [])
                    <div class="mt-4">
                        <x-mapa
                            wire:key="mapa-ruta-{{ md5(json_encode($puntosMapa)) }}"
                            modo="ver-ruta"
                            :puntos="$puntosMapa"
                        />
                        <p class="mt-1 text-xs text-brand-text/50">Solo ADMINISTRADOR puede ver las coordenadas de los proveedores.</p>
                    </div>
                @endif
            </div>
        </form>

        <x-modal nombre="mover-proveedor" :abierto="$proveedorParaMoverId !== null" titulo="Mover a otra ruta" cerrar="cancelarMover">
            <p class="text-sm text-brand-text/60">
                {{ $proveedores[$proveedorParaMoverId]->nombre ?? 'Este proveedor' }} se quitará de esta ruta y se
                agregará al final de la ruta que elijas.
            </p>

            <div class="mt-4">
                <label class="mb-1.5 block text-sm font-medium text-brand-text">Ruta de destino</label>
                <select wire:model="rutaDestinoId" class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40">
                    <option value="">Selecciona…</option>
                    @forelse ($rutasDestinoDisponibles as $rutaDestino)
                        <option value="{{ $rutaDestino->id }}">{{ $rutaDestino->nombre }} — {{ $rutaDestino->fecha->format('d/m/Y') }}</option>
                    @empty
                        <option value="" disabled>No hay otras rutas en curso</option>
                    @endforelse
                </select>
                @error('rutaDestinoId')<p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>@enderror
            </div>

            <x-slot:acciones>
                <x-button type="button" variant="primary" wire:click="moverProveedor">Mover</x-button>
                <x-button type="button" variant="secondary" wire:click="cancelarMover">Cancelar</x-button>
            </x-slot:acciones>
        </x-modal>

        <x-slot:acciones>
            @if ($modoRuta !== 'ver')
                <x-button type="submit" form="modal-ruta-formulario-form" variant="primary">Guardar ruta</x-button>
            @endif
            <x-button type="button" variant="secondary" wire:click="cancelarFormulario">{{ $modoRuta === 'ver' ? 'Cerrar' : 'Cancelar' }}</x-button>
        </x-slot:acciones>
    </x-modal>

    <x-modal nombre="cerrar-ruta" :abierto="(bool) $rutaParaCerrarId" titulo="Cerrar ruta" cerrar="cancelarCierre">
        <p class="text-sm text-brand-text/60">
            Una sola descarga con el volumen total acumulado en el centro de sector al terminar el recorrido.
        </p>
        <form wire:submit="cerrarRuta" id="modal-cerrar-ruta-form" class="mt-4 space-y-4">
            <x-input label="Volumen descargado (L)" type="number" step="0.01" wire:model="volumenDescargadoLitros" :error="$errors->first('volumenDescargadoLitros')" />
        </form>

        <x-slot:acciones>
            <x-button type="submit" form="modal-cerrar-ruta-form" variant="primary">Confirmar cierre</x-button>
            <x-button type="button" variant="secondary" wire:click="cancelarCierre">Cancelar</x-button>
        </x-slot:acciones>
    </x-modal>
</div>
