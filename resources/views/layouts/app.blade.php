@php
    $usuario = auth()->user();
    $grupos = \App\Support\MenuPanel::grupos($usuario);
    $grupoActivo = \App\Support\MenuPanel::grupoActivo($grupos);
    $accesos = \App\Support\MenuPanel::accesosRapidos($grupos);
    $esPanel = request()->routeIs('dashboard');
    $iniciales = $usuario ? Str::of($usuario->nombre_completo)->explode(' ')->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('') : '';
    $hora = now()->hour;
    $saludo = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');
    $primerNombre = $usuario ? Str::of($usuario->nombre_completo)->before(' ')->toString() : '';
@endphp
<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'AcopioLeche' }} · EcoLácteos Huata</title>
    {{-- Antes de pintar: el tema guardado, para que el modo oscuro no parpadee en blanco. --}}
    <script>try{var t=localStorage.getItem('acopio-tema');if(t==='oscuro'||(!t&&matchMedia('(prefers-color-scheme: dark)').matches))document.documentElement.classList.add('dark')}catch(e){}</script>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-brand-bg font-sans text-brand-text antialiased">
    <div class="flex h-full">

        {{-- Barra delgada de íconos: accesos rápidos, tema y salir --}}
        <aside class="hidden w-[76px] shrink-0 flex-col items-center gap-2 border-r border-brand-light bg-superficie py-5 lg:flex print:hidden">
            <a href="{{ route('dashboard') }}" wire:navigate class="mb-4" title="EcoLácteos Huata">
                <img src="{{ asset('images/logo.png') }}" alt="EcoLácteos Huata" class="size-10 object-contain">
            </a>

            @foreach ($accesos as $acceso)
                @php $activo = request()->routeIs($acceso['patron']); @endphp
                <a
                    href="{{ route($acceso['ruta']) }}"
                    wire:navigate
                    title="{{ $acceso['titulo'] }}"
                    aria-label="{{ $acceso['titulo'] }}"
                    @class([
                        'group relative flex size-11 items-center justify-center rounded-2xl transition',
                        'bg-brand-dark text-white shadow-tarjeta dark:text-brand-bg' => $activo,
                        'text-brand-text-secondary hover:bg-brand-bg hover:text-brand-dark' => ! $activo,
                    ])
                >
                    <x-icono :nombre="$acceso['icono']" />
                    <span class="pointer-events-none absolute left-full z-50 ml-3 whitespace-nowrap rounded-lg bg-brand-text px-2.5 py-1 text-xs font-semibold text-brand-bg opacity-0 shadow-tarjeta transition group-hover:opacity-100">{{ $acceso['titulo'] }}</span>
                </a>
            @endforeach

            <div class="mt-auto flex flex-col items-center gap-2">
                <button
                    type="button"
                    onclick="cambiarTema(event)"
                    title="Cambiar a modo claro u oscuro"
                    aria-label="Cambiar a modo claro u oscuro"
                    class="flex size-11 items-center justify-center rounded-2xl text-brand-text-secondary transition hover:bg-brand-bg hover:text-brand-dark"
                >
                    <x-icono nombre="luna" class="dark:hidden" />
                    <x-icono nombre="sol" class="hidden dark:block" />
                </button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="Cerrar sesión" aria-label="Cerrar sesión" class="flex size-11 items-center justify-center rounded-2xl text-brand-text-secondary transition hover:bg-brand-red-soft hover:text-brand-red">
                        <x-icono nombre="salir" />
                    </button>
                </form>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Encabezado: pestañas de grupo y, debajo, las secciones del grupo activo --}}
            <header class="sticky top-0 z-30 border-b border-brand-light bg-superficie/85 backdrop-blur-xl print:hidden">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-2 px-4 py-3 lg:flex-nowrap lg:px-8">
                    <a href="{{ route('dashboard') }}" wire:navigate class="flex shrink-0 items-center gap-2 lg:hidden">
                        <img src="{{ asset('images/logo.png') }}" alt="EcoLácteos Huata" class="size-9 object-contain">
                    </a>
                    <p class="hidden shrink-0 font-display text-base font-extrabold tracking-tight text-brand-dark lg:block">EcoLácteos <span class="font-semibold text-brand-text-secondary">Huata</span></p>

                    <nav x-data="pestanas('grupos')" class="sin-barra relative order-last flex w-full min-w-0 items-center gap-1 overflow-x-auto rounded-full bg-brand-bg p-1 lg:order-none lg:mx-auto lg:w-auto">
                        <span class="pointer-events-none absolute inset-y-1 rounded-full bg-brand-dark shadow-tarjeta" :style="estilo"></span>
                        @foreach ($grupos as $grupo)
                            @php $activo = $grupoActivo && $grupoActivo['clave'] === $grupo['clave']; @endphp
                            <a
                                href="{{ route($grupo['secciones'][0]['ruta']) }}"
                                wire:navigate
                                @if ($activo) data-activa aria-current="page" @endif
                                @class([
                                    'relative z-10 whitespace-nowrap rounded-full px-4 py-2 text-sm font-semibold transition-colors duration-300',
                                    'text-white dark:text-brand-bg' => $activo,
                                    'text-brand-text-secondary hover:text-brand-text' => ! $activo,
                                ])
                            >{{ $grupo['titulo'] }}</a>
                        @endforeach
                    </nav>

                    <div class="ml-auto flex shrink-0 items-center gap-2 lg:ml-0">
                        <button
                            type="button"
                            onclick="cambiarTema(event)"
                            aria-label="Cambiar a modo claro u oscuro"
                            class="flex size-10 items-center justify-center rounded-full text-brand-text-secondary transition hover:bg-brand-bg hover:text-brand-dark lg:hidden"
                        >
                            <x-icono nombre="luna" class="dark:hidden" />
                            <x-icono nombre="sol" class="hidden dark:block" />
                        </button>

                        @auth
                            <div x-data="{ abierto: false }" class="relative" @click.outside="abierto = false" @keydown.escape.window="abierto = false">
                                <button type="button" @click="abierto = ! abierto" class="flex items-center gap-2.5 rounded-full py-1 pl-1 pr-2 transition hover:bg-brand-bg" aria-haspopup="menu" :aria-expanded="abierto">
                                    <span class="flex size-9 items-center justify-center rounded-full bg-brand-amber font-display text-sm font-bold text-[#1c2a1b]">{{ $iniciales }}</span>
                                    <span class="hidden text-left leading-tight sm:block">
                                        <span class="block text-sm font-semibold text-brand-text">{{ $usuario->nombre_completo }}</span>
                                        <span class="block text-xs text-brand-text-secondary">{{ $usuario->rol->etiqueta() }}</span>
                                    </span>
                                    <x-icono nombre="abajo" clase="size-4" class="hidden text-brand-text-secondary sm:block" />
                                </button>
                                <div
                                    x-show="abierto"
                                    x-transition:enter="transition ease-out duration-200"
                                    x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
                                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                    x-transition:leave="transition ease-in duration-100"
                                    x-transition:leave-start="opacity-100"
                                    x-transition:leave-end="opacity-0"
                                    style="display: none"
                                    role="menu"
                                    class="absolute right-0 z-50 mt-2 w-60 origin-top-right rounded-2xl border border-brand-light bg-superficie p-2 shadow-tarjeta-elevada"
                                >
                                    <div class="px-3 py-2 sm:hidden">
                                        <p class="text-sm font-semibold text-brand-text">{{ $usuario->nombre_completo }}</p>
                                        <p class="text-xs text-brand-text-secondary">{{ $usuario->rol->etiqueta() }}</p>
                                    </div>
                                    <a href="{{ route('cuenta.contrasena') }}" wire:navigate role="menuitem" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-brand-text hover:bg-brand-bg">
                                        <x-icono nombre="candado" clase="size-4" /> Cambiar contraseña
                                    </a>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" role="menuitem" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-brand-red hover:bg-brand-red-soft">
                                            <x-icono nombre="salir" clase="size-4" /> Cerrar sesión
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endauth
                    </div>
                </div>

                @if ($grupoActivo && count($grupoActivo['secciones']) > 1)
                    <nav x-data="pestanas('secciones-{{ $grupoActivo['clave'] }}')" class="sin-barra relative flex gap-1 overflow-x-auto px-4 lg:px-8">
                        <span class="pointer-events-none absolute bottom-0 h-0.5 rounded-full bg-brand-amber" :style="estilo"></span>
                        @foreach ($grupoActivo['secciones'] as $seccion)
                            @php $activa = request()->routeIs($seccion['patron']); @endphp
                            <a
                                href="{{ route($seccion['ruta']) }}"
                                wire:navigate
                                @if ($activa) data-activa aria-current="page" @endif
                                @class([
                                    'flex items-center gap-2 whitespace-nowrap px-3 pb-3 pt-1 text-sm font-semibold transition-colors',
                                    'text-brand-dark' => $activa,
                                    'text-brand-text-secondary hover:text-brand-text' => ! $activa,
                                ])
                            >
                                <x-icono :nombre="$seccion['icono']" clase="size-4" />
                                {{ $seccion['titulo'] }}
                            </a>
                        @endforeach
                    </nav>
                @endif
            </header>

            <main class="content-scroll flex-1 overflow-y-auto px-4 py-6 lg:px-10 lg:py-8">
                <div class="entrada mx-auto max-w-7xl space-y-6">
                    <div>
                        @if ($esPanel)
                            <h1 class="font-display text-3xl font-extrabold tracking-tight text-brand-text">{{ $saludo }}, {{ $primerNombre }}</h1>
                            <p class="mt-1 text-sm text-brand-text-secondary">{{ ucfirst(now()->locale('es')->isoFormat('dddd D [de] MMMM')) }} · así va el acopio de hoy.</p>
                        @else
                            <h1 class="font-display text-3xl font-extrabold tracking-tight text-brand-text">{{ $title ?? 'Panel de control' }}</h1>
                            @if ($grupoActivo)
                                <p class="mt-1 text-sm text-brand-text-secondary">{{ $grupoActivo['titulo'] }}</p>
                            @endif
                        @endif
                    </div>

                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>
</body>
</html>
