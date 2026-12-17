@props(['size' => 48, 'showText' => true])

<div {{ $attributes->class(['flex items-center gap-3']) }}>
    <img
        src="{{ asset('images/logo.png') }}"
        alt="Sello institucional EcoLácteos Huata"
        height="{{ $size }}"
        class="shrink-0"
        style="height: {{ $size }}px; width: auto;"
    >

    @if ($showText)
        <div class="leading-tight">
            <p class="font-display font-extrabold text-lg tracking-tight">EcoLácteos Huata</p>
            <p class="text-xs opacity-75 -mt-0.5">Sistema de Acopio de Leche</p>
        </div>
    @endif
</div>
