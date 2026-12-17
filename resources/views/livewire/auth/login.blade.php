<div class="w-full max-w-md">
    <div class="mb-8 flex justify-center text-brand-dark">
        <x-logo :size="72" />
    </div>

    <x-card class="shadow-md">
        <h2 class="font-display text-xl font-bold text-brand-dark">Iniciar sesión</h2>
        <p class="mt-1 text-sm text-brand-text/60">Ingresa con tu usuario y contraseña asignados.</p>

        <form wire:submit="iniciarSesion" class="mt-6 space-y-4">
            <x-input
                label="Usuario"
                type="text"
                wire:model="nombreUsuario"
                autocomplete="username"
                :error="$errors->first('nombreUsuario')"
            />

            <div x-data="{ mostrar: false }">
                <label class="mb-1.5 block text-sm font-medium text-brand-text">Contraseña</label>
                <div class="relative">
                    <input
                        :type="mostrar ? 'text' : 'password'"
                        wire:model="password"
                        autocomplete="current-password"
                        @class([
                            'block w-full rounded-xl border bg-superficie px-3.5 py-2.5 pr-11 text-sm text-brand-text placeholder:text-brand-text/40',
                            'focus:outline-none focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium',
                            'border-brand-red' => $errors->has('password'),
                            'border-brand-text/15' => ! $errors->has('password'),
                        ])
                    />
                    <button
                        type="button"
                        @click="mostrar = ! mostrar"
                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-brand-text/40 hover:text-brand-text"
                        aria-label="Mostrar u ocultar contraseña"
                    >
                        <svg x-show="! mostrar" xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7Z" />
                            <circle cx="12" cy="12" r="3" />
                        </svg>
                        <svg x-show="mostrar" xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none">
                            <path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-7 0-11-7-11-7a21.6 21.6 0 0 1 5.06-6.06M9.9 4.24A10.94 10.94 0 0 1 12 4c7 0 11 7 11 7a21.6 21.6 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24" />
                            <path d="M1 1l22 22" />
                        </svg>
                    </button>
                </div>
                @error('password')
                    <p class="mt-1.5 text-xs font-medium text-brand-red">{{ $message }}</p>
                @enderror
            </div>

            <x-button type="submit" variant="primary" class="w-full justify-center">
                Ingresar
            </x-button>
        </form>
    </x-card>

    <p class="mt-6 text-center text-xs text-brand-text/50">Municipalidad de Huata · Puno</p>
</div>
