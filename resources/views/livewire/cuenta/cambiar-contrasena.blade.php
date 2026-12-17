<div class="max-w-lg space-y-6">
    @if ($cambiada)
        <div class="rounded-2xl bg-brand-medium/10 px-4 py-3 text-sm font-medium text-brand-medium">
            Contraseña cambiada. Se cerraron tus otras sesiones: en la app vuelve a entrar con la nueva contraseña.
        </div>
    @endif

    <x-card>
        <form wire:submit="guardar" class="space-y-4">
            <x-input label="Contraseña actual" type="password" autocomplete="current-password" wire:model="actual" :error="$errors->first('actual')" />
            <x-input label="Nueva contraseña" type="password" autocomplete="new-password" wire:model="nueva" :error="$errors->first('nueva')" />
            <x-input label="Repite la nueva contraseña" type="password" autocomplete="new-password" wire:model="confirmacion" :error="$errors->first('confirmacion')" />
            <p class="text-xs text-brand-text/60">Al menos {{ \App\Application\Auth\CambiarContrasena::LONGITUD_MINIMA }} caracteres, con letras y números.</p>
            <x-button type="submit" variant="primary">Cambiar contraseña</x-button>
        </form>
    </x-card>
</div>
