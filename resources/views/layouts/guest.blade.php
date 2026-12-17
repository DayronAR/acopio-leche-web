<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'AcopioLeche' }}</title>
    <script>try{var t=localStorage.getItem('acopio-tema');if(t==='oscuro'||(!t&&matchMedia('(prefers-color-scheme: dark)').matches))document.documentElement.classList.add('dark')}catch(e){}</script>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-brand-bg font-sans text-brand-text antialiased">
    {{-- Fondo con dos manchas suaves de los colores de marca --}}
    <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
        <div class="absolute -left-32 -top-32 size-[28rem] rounded-full bg-brand-dark/15 blur-3xl"></div>
        <div class="absolute -bottom-40 -right-24 size-[30rem] rounded-full bg-brand-amber/20 blur-3xl"></div>
    </div>

    <button
        type="button"
        onclick="cambiarTema(event)"
        aria-label="Cambiar a modo claro u oscuro"
        class="fixed right-4 top-4 z-10 flex size-11 items-center justify-center rounded-full border border-brand-light bg-superficie text-brand-text-secondary shadow-tarjeta transition hover:text-brand-dark"
    >
        <x-icono nombre="luna" class="dark:hidden" />
        <x-icono nombre="sol" class="hidden dark:block" />
    </button>

    <div class="relative flex min-h-full flex-col items-center justify-center px-4 py-12">
        <div class="entrada flex w-full flex-col items-center">
            {{ $slot }}
        </div>
    </div>
</body>
</html>
