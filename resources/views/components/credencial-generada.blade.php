@props(['nombreCompleto', 'nombreUsuario', 'contrasena', 'rolLabel'])

<div {{ $attributes->class([
    'rounded-2xl border-2 border-dashed border-brand-medium bg-brand-light/60 p-6',
    'print:border-none print:bg-white print:p-0',
]) }}>
    <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-medium/10 px-2.5 py-1 text-xs font-semibold text-brand-medium">
            Contraseña generada — se muestra una sola vez
        </span>
        <button
            type="button"
            onclick="window.print()"
            class="text-sm font-semibold text-brand-dark underline decoration-brand-amber decoration-2 underline-offset-2"
        >
            Imprimir credencial
        </button>
    </div>

    <div class="mt-4 hidden items-center gap-3 text-brand-dark print:mb-6 print:flex">
        <x-logo :size="40" :show-text="true" />
    </div>

    <div class="mt-4 grid grid-cols-2 gap-4 print:mt-0">
        <div>
            <p class="text-xs uppercase tracking-wide text-brand-text/50">Nombre</p>
            <p class="font-semibold text-brand-text">{{ $nombreCompleto }}</p>
        </div>
        <div>
            <p class="text-xs uppercase tracking-wide text-brand-text/50">Rol</p>
            <p class="font-semibold text-brand-text">{{ $rolLabel }}</p>
        </div>
        <div>
            <p class="text-xs uppercase tracking-wide text-brand-text/50">Usuario</p>
            <p class="font-display text-lg font-bold text-brand-dark">{{ $nombreUsuario }}</p>
        </div>
        <div>
            <p class="text-xs uppercase tracking-wide text-brand-text/50">Contraseña temporal</p>
            <p class="font-display text-lg font-bold tracking-widest text-brand-dark">{{ $contrasena }}</p>
        </div>
    </div>

    <p class="mt-4 text-xs text-brand-text/50 print:hidden">
        Entrega esta contraseña a la persona ahora mismo: no podrás volver a verla después de salir de esta pantalla.
    </p>
</div>
