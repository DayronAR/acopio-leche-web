@props([
    'nombre',
    'abierto' => false,
    'titulo' => null,
    'tamano' => 'normal',
    // Nombre del método Livewire (sin argumentos) que efectivamente cierra el modal del lado
    // del servidor — la X, Cancelar, Esc y el fondo (tras confirmar) terminan llamándolo.
    'cerrar',
])

@php
    $tamanos = [
        'normal' => 'sm:max-w-[560px]',
        'grande' => 'sm:max-w-[760px]',
        'panel' => '',
    ];
    $claseTamano = $tamanos[$tamano] ?? $tamanos['normal'];
    $esPanel = $tamano === 'panel';
    $tituloId = "modal-{$nombre}-titulo";
@endphp

{{--
    Un solo componente de modal para toda la app (Fase 1 del rediseño a modales). Montaje y
    desmontaje 100% server-driven (@if($abierto)): el formulario/mapa de adentro nace y muere
    con el modal, así <x-mapa> siempre se inicializa ya visible — no hace falta ningún evento
    para forzar invalidateSize() de Leaflet, ni al abrir ni al reabrir varias veces seguidas.

    "cerrar" es el ÚNICO método Livewire con el que este componente sabe volver a
    abierto=false; X, Esc y el fondo (tras confirmar si hay cambios) lo invocan por $wire.
    El botón "Cancelar" de cada formulario sigue llamándolo directo con wire:click, igual que
    hoy — no pasa por el filtro de "¿Descartar cambios?" (ver conversación: ese filtro es
    específicamente para el clic accidental en el fondo, no para una cancelación explícita).

    Estructura de 3 franjas (encabezado y pie fijos, solo el cuerpo hace scroll): el slot
    "acciones" es OPCIONAL — los modales de confirmación simples pueden seguir poniendo sus
    botones dentro del slot por defecto si no les hace falta un pie fijo. Cuando el cuerpo
    tiene un <form>, dale un id="modal-{{ $nombre }}-form" y usa form="modal-{{ $nombre }}-form"
    en el botón submit de "acciones" — el pie vive FUERA del <form> (son franjas hermanas
    dentro del panel), así que un simple type="submit" ahí no lo dispararía.

    z-[1100]/z-[1110] (no z-50): Leaflet mete controles con z-index 1000 en el propio
    documento (fuera del contexto de apilamiento que aísla <x-mapa>, ver ese componente), así
    que el modal necesita quedar claramente por encima de eso — no solo de contenido normal de
    la página. Clases literales a propósito (no concatenadas con Blade) para que Tailwind las
    detecte en el escaneo estático de contenido.

    x-teleport="body": el z-index de arriba deja de ser suficiente en cuanto el modal nace
    DENTRO de un contenedor con su propio contexto de apilamiento (un ancestro con transform,
    filter, contain, will-change, opacity<1 o su propio z-index) — en ese caso ningún z-index
    del modal, por alto que sea, puede escapar de ese ancestro. Pasó en Rutas → "Mover a otra
    ruta" con el mapa de la página detrás. Teletransportar el nodo a <body> en cuanto Alpine lo
    monta lo saca de CUALQUIER ancestro de la pantalla que lo abre, así que ya no importa qué
    contenedores tenga cada pantalla ni si cambian en el futuro. Livewire tiene soporte nativo
    para reconciliar nodos teletransportados entre renders, así que wire:model/wire:click/$wire
    adentro del modal funcionan igual.

    IMPORTANTE: x-teleport SOLO funciona puesto en un <template> (lo exige Alpine — un <div>
    no tiene `.content`, así que el clon que arma Alpine internamente explota). Si se pone
    directo en el <div>, Alpine tira un TypeError al abrir el modal y, como "teleport" es la
    ÚLTIMA directiva en su orden de prioridad, la excepción interrumpe el recorrido del árbol
    ANTES de bajar a los hijos — ningún wire:click/x-on de adentro del modal (X, Cancelar,
    inputs, mapa) llega a inicializarse. Pasó exactamente eso en este componente; por eso el
    <template> de abajo no es cosmético.
--}}
@if ($abierto)
    <template x-teleport="body">
        <div
            x-data="modal(@js(['metodoCerrar' => $cerrar]))"
            x-init="abrir()"
            x-on:keydown.escape.window="cerrarInmediato()"
            class="fixed inset-0 z-[1100] flex {{ $esPanel ? 'justify-end' : 'items-center justify-center p-4' }}"
        >
            <div class="absolute inset-0 z-[1100] bg-black/45 backdrop-blur-sm" aria-hidden="true" x-on:click="intentarCerrarPorFondo()"></div>

            <div
                x-ref="panel"
                x-on:keydown.tab="atraparFoco($event)"
                role="dialog"
                aria-modal="true"
                aria-labelledby="{{ $tituloId }}"
                tabindex="-1"
                {{ $attributes->class([
                    'modal-aparecer relative z-[1110] flex w-full flex-col bg-superficie shadow-tarjeta-elevada outline-none focus:outline-none focus-visible:outline-none',
                    'h-full sm:h-auto sm:max-h-[85vh] sm:rounded-3xl' => ! $esPanel,
                    'sm:w-auto' => ! $esPanel,
                    'h-full w-full sm:w-[480px] sm:max-h-[85vh]' => $esPanel,
                    $claseTamano,
                ]) }}
            >
                <div class="flex shrink-0 items-start justify-between gap-4 border-b border-brand-light p-6">
                    <h2 id="{{ $tituloId }}" class="font-display text-lg font-bold text-brand-text">{{ $titulo }}</h2>
                    <button
                        type="button"
                        x-on:click="cerrarInmediato()"
                        aria-label="Cerrar"
                        class="shrink-0 rounded-lg p-1 text-brand-text/40 hover:bg-brand-light hover:text-brand-text focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-dark"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-6">
                    {{ $slot }}
                </div>

                @isset($acciones)
                    <div class="flex shrink-0 flex-row-reverse flex-wrap justify-start gap-3 border-t border-brand-light p-6">
                        {{ $acciones }}
                    </div>
                @endisset

                <template x-if="confirmandoDescarte">
                    <div class="absolute inset-0 flex items-center justify-center bg-superficie/95 p-6">
                        <div class="w-full max-w-sm rounded-2xl border border-brand-light bg-superficie p-5 text-center shadow-lg">
                            <p class="font-display text-base font-bold text-brand-text">¿Descartar cambios?</p>
                            <p class="mt-1.5 text-sm text-brand-text/60">Hay cambios sin guardar en este formulario.</p>
                            <div class="mt-4 flex justify-center gap-3">
                                <x-button type="button" variant="danger" x-on:click="confirmarDescarte()">Descartar</x-button>
                                <x-button type="button" variant="secondary" x-on:click="seguirEditando()">Seguir editando</x-button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </template>
@endif

@script
<script>
    Alpine.data('modal', (config) => ({
        confirmandoDescarte: false,
        elementoConFocoPrevio: null,

        abrir() {
            this.elementoConFocoPrevio = document.activeElement;

            window.__modalesAbiertos = (window.__modalesAbiertos || 0) + 1;
            document.body.style.overflow = 'hidden';

            this.$nextTick(() => this.$refs.panel.focus());
        },

        cerrarInmediato() {
            this.confirmandoDescarte = false;

            window.__modalesAbiertos = Math.max(0, (window.__modalesAbiertos || 1) - 1);
            if (window.__modalesAbiertos === 0) {
                document.body.style.removeProperty('overflow');
            }

            if (this.elementoConFocoPrevio instanceof HTMLElement) {
                this.elementoConFocoPrevio.focus();
            }

            this.$wire[config.metodoCerrar]();
        },

        intentarCerrarPorFondo() {
            if (this.$wire.$dirty()) {
                this.confirmandoDescarte = true;
                return;
            }

            this.cerrarInmediato();
        },

        confirmarDescarte() {
            this.cerrarInmediato();
        },

        seguirEditando() {
            this.confirmandoDescarte = false;
        },

        atraparFoco(evento) {
            const foco = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
            const focables = Array.from(this.$refs.panel.querySelectorAll(foco));

            if (focables.length === 0) {
                return;
            }

            const primero = focables[0];
            const ultimo = focables[focables.length - 1];

            if (evento.shiftKey && document.activeElement === primero) {
                evento.preventDefault();
                ultimo.focus();
            } else if (! evento.shiftKey && document.activeElement === ultimo) {
                evento.preventDefault();
                primero.focus();
            }
        },
    }))
</script>
@endscript
