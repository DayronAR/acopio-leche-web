<div class="space-y-6">
    @if (session('mensaje'))
        <div class="rounded-2xl bg-brand-medium/10 px-4 py-3 text-sm font-medium text-brand-medium">
            {{ session('mensaje') }}
        </div>
    @endif

    <div class="flex items-center justify-between">
        <p class="text-sm text-brand-text/60">{{ $usuarios->count() }} cuenta(s) registradas.</p>
        <x-button type="button" variant="primary" wire:click="nuevo">+ Nuevo usuario</x-button>
    </div>

    @if ($bannerContrasena)
        <x-credencial-generada
            :nombre-completo="$bannerNombreCompleto"
            :nombre-usuario="$bannerNombreUsuario"
            :rol-label="$bannerRolLabel"
            :contrasena="$bannerContrasena"
        />
        <button wire:click="cerrarBanner" type="button" class="text-sm font-medium text-brand-text/50 underline print:hidden">
            Ya se la entregué, ocultar
        </button>
    @endif

    <x-table>
        <x-slot:head>
            <tr>
                <th class="px-4 py-3">Nombre</th>
                <th class="px-4 py-3">Usuario</th>
                <th class="px-4 py-3">Rol</th>
                <th class="px-4 py-3">Vinculado a</th>
                <th class="px-4 py-3"></th>
            </tr>
        </x-slot:head>
        @forelse ($usuarios as $usuario)
            <tr wire:key="usuario-{{ $usuario->id }}">
                <td class="px-4 py-3 font-medium text-brand-text">{{ $usuario->nombre_completo }}</td>
                <td class="px-4 py-3 text-brand-text/70">{{ $usuario->nombre_usuario }}</td>
                <td class="px-4 py-3"><x-badge color="neutral">{{ $usuario->rol->etiqueta() }}</x-badge></td>
                <td class="px-4 py-3 text-brand-text/70">
                    @if ($usuario->acopiador)
                        {{ $usuario->acopiador->nombre }}
                        <span class="text-brand-text/40">· {{ $usuario->acopiador->centroAcopio?->nombre ?? 'sin centro' }}</span>
                    @else
                        {{ $usuario->proveedor?->nombre ?? '—' }}
                    @endif
                </td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                    <button type="button" wire:click="editar('{{ $usuario->id }}')" class="accion accion-verde mr-1.5"><x-icono nombre="lapiz" clase="size-3.5" />Editar</button>
                    <button
                        type="button"
                        wire:click="restablecer('{{ $usuario->id }}')"
                        wire:confirm="¿Restablecer la contraseña de {{ $usuario->nombre_completo }}? La contraseña actual dejará de funcionar de inmediato."
                        class="accion accion-verde"
                    >
                        <x-icono nombre="llave" clase="size-3.5" />Restablecer contraseña
                    </button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    <x-empty-state
                        title="Sin cuentas de usuario todavía"
                        description="Crea la primera cuenta para que el personal (acopiadores, encargados de pagos, productores) pueda iniciar sesión con su propio usuario y rol."
                        actionLabel="+ Crear primer usuario"
                        actionWire="nuevo"
                    >
                        <x-slot:icon>
                            <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                <path d="M16 3.128a4 4 0 0 1 0 7.744" />
                                <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                                <circle cx="9" cy="7" r="4" />
                            </svg>
                        </x-slot:icon>
                    </x-empty-state>
                </td>
            </tr>
        @endforelse
    </x-table>

    <x-modal
        nombre="usuario-formulario"
        :abierto="$mostrarFormulario"
        :titulo="$usuarioIdEditar ? 'Editar usuario' : 'Nuevo usuario'"
        cerrar="cancelarFormulario"
    >
        <form wire:submit="guardar" id="modal-usuario-formulario-form" class="space-y-4">
            <x-input
                label="Nombre completo"
                type="text"
                wire:model="nombreCompleto"
                placeholder="Rosa Quispe Mamani"
                :error="$errors->first('nombreCompleto')"
            />

            <x-input
                label="Nombre de usuario"
                type="text"
                wire:model="nombreUsuario"
                placeholder="rquispe"
                :error="$errors->first('nombreUsuario')"
            />

            <div>
                <label class="mb-1.5 block text-sm font-medium text-brand-text">Rol</label>
                <select
                    wire:model.live="rol"
                    class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40"
                >
                    <option value="">Selecciona un rol…</option>
                    @foreach ($roles as $r)
                        <option value="{{ $r->value }}">{{ $r->etiqueta() }}</option>
                    @endforeach
                </select>
                @error('rol')
                    <p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>
                @enderror
            </div>

            @include('livewire.usuarios._vinculos', ['fichaNueva' => \App\Livewire\Usuarios\Index::FICHA_NUEVA])

            @if ($usuarioIdEditar)
                <p class="text-xs text-brand-text/50">La contraseña no se edita aquí: se reemplaza con «Restablecer contraseña» desde el listado de usuarios.</p>
            @endif
        </form>

        <x-slot:acciones>
            <x-button type="submit" form="modal-usuario-formulario-form" variant="primary">
                {{ $usuarioIdEditar ? 'Guardar cambios' : 'Crear cuenta' }}
            </x-button>
            <x-button type="button" variant="secondary" wire:click="cancelarFormulario">Cancelar</x-button>
        </x-slot:acciones>
    </x-modal>
</div>
