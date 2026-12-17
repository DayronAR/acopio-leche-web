{{--
    Campos de vínculo que dependen del rol, compartidos por las pantallas de crear y editar
    usuario. $fichaNueva es el valor centinela del selector de ficha (Crear/Editar::FICHA_NUEVA).

    Ojo: el centro de acopio NO se pide aquí para la cuenta — vive en la ficha de acopiadores.
--}}
@if ($rol === \App\Domain\Enums\RolUsuario::ACOPIADOR->value)
    <div>
        <label class="mb-1.5 block text-sm font-medium text-brand-text">Ficha de acopiador</label>
        <select
            wire:model.live="acopiadorId"
            class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40"
        >
            <option value="">Selecciona una ficha…</option>
            <option value="{{ $fichaNueva }}">+ Crear una ficha nueva para esta persona</option>
            @foreach ($acopiadores as $acopiador)
                <option value="{{ $acopiador->id }}">{{ $acopiador->nombre }} — {{ $acopiador->centroAcopio?->nombre ?? 'sin centro' }}</option>
            @endforeach
        </select>
        @error('acopiadorId')
            <p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>
        @enderror
        <p class="mt-1.5 text-xs text-brand-text/50">El centro de acopio, el vehículo y los sectores se guardan en la ficha, no en la cuenta.</p>
    </div>

    @if ($acopiadorId === $fichaNueva)
        <div class="space-y-4 rounded-2xl border border-brand-text/10 bg-brand-text/[0.02] p-4">
            <p class="text-sm font-semibold text-brand-text">Datos de la ficha nueva</p>
            <p class="-mt-2 text-xs text-brand-text/50">Se registrará en la sección Acopiadores a nombre de «{{ $nombreCompleto !== '' ? $nombreCompleto : 'la persona' }}».</p>

            <div>
                <label class="mb-1.5 block text-sm font-medium text-brand-text">Centro de acopio</label>
                <select
                    wire:model="fichaCentroAcopioId"
                    class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40"
                >
                    <option value="">Selecciona un centro…</option>
                    @foreach ($centros as $centro)
                        <option value="{{ $centro->id }}">{{ $centro->nombre }}</option>
                    @endforeach
                </select>
                @error('fichaCentroAcopioId')
                    <p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>
                @enderror
                @if ($centros->isEmpty())
                    <p class="mt-1.5 text-xs text-brand-amber">Aún no hay centros de acopio registrados (se crean en la sección Centros de acopio).</p>
                @endif
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-medium text-brand-text">Vehículo</label>
                <select
                    wire:model="fichaVehiculo"
                    class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40"
                >
                    <option value="">Selecciona un vehículo…</option>
                    @foreach ($vehiculos as $v)
                        <option value="{{ $v }}">{{ $v }}</option>
                    @endforeach
                </select>
                @error('fichaVehiculo')
                    <p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-medium text-brand-text">Sectores asignados</label>
                <div class="flex flex-wrap gap-4">
                    @foreach ($sectores as $sector)
                        <label class="flex items-center gap-2 text-sm text-brand-text">
                            <input type="checkbox" value="{{ $sector }}" wire:model="fichaSectores" class="rounded border-brand-text/30 text-brand-medium focus:ring-brand-medium/40">
                            {{ $sector }}
                        </label>
                    @endforeach
                </div>
                @error('fichaSectores')
                    <p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>
                @enderror
            </div>
        </div>
    @endif
@endif

@if ($rol === \App\Domain\Enums\RolUsuario::PRODUCTOR->value)
    <div>
        <label class="mb-1.5 block text-sm font-medium text-brand-text">Proveedor vinculado</label>
        <select
            wire:model="proveedorId"
            class="block w-full rounded-xl border border-brand-text/15 px-3.5 py-2.5 text-sm text-brand-text focus:border-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium/40"
        >
            <option value="">Selecciona un proveedor…</option>
            @foreach ($proveedores as $proveedor)
                <option value="{{ $proveedor->id }}">{{ $proveedor->nombre }}</option>
            @endforeach
        </select>
        @error('proveedorId')
            <p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>
        @enderror
        @if ($proveedores->isEmpty())
            <p class="mt-1.5 text-xs text-brand-amber">Aún no hay proveedores registrados (se crean en la sección Proveedores).</p>
        @endif
    </div>
@endif
