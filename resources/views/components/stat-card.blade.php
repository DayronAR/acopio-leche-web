@props(['color' => 'primary', 'label', 'value', 'unit' => null, 'size' => 'md'])

{{-- Cifra destacada del panel: el número sube contando (x-contar) y la tarjeta se eleva al pasar el mouse. --}}
@php
    $palette = [
        'primary' => ['chip' => 'bg-brand-dark text-white dark:text-brand-bg', 'value' => 'text-brand-text', 'fondo' => ''],
        'soft' => ['chip' => 'bg-brand-dark/10 text-brand-dark', 'value' => 'text-brand-text', 'fondo' => ''],
        'warning' => ['chip' => 'bg-brand-amber-soft text-brand-amber-text', 'value' => 'text-brand-text', 'fondo' => ''],
        'danger' => ['chip' => 'bg-brand-red-soft text-brand-red', 'value' => 'text-brand-red', 'fondo' => ''],
        'success' => ['chip' => 'bg-brand-medium/10 text-brand-medium', 'value' => 'text-brand-text', 'fondo' => ''],
        // Tarjeta protagonista: degradado de marca, como la tarjeta naranja del diseño de referencia.
        'destacada' => ['chip' => 'bg-white/15 text-white', 'value' => 'text-white', 'fondo' => 'bg-gradient-to-br from-[#2d4f2b] to-[#1f3a1e] text-white border-transparent dark:from-[#2d4f2b] dark:to-[#142614]'],
    ];
    $p = $palette[$color] ?? $palette['primary'];
    $isLarge = $size === 'lg';
    $esDestacada = $color === 'destacada';
@endphp

<x-card elevable {{ $attributes->class([$p['fondo'], 'relative overflow-hidden']) }}>
    @if ($esDestacada)
        <span class="pointer-events-none absolute -right-10 -top-16 size-48 rounded-full bg-white/10 blur-2xl"></span>
        <span class="pointer-events-none absolute -bottom-28 -right-20 size-52 rounded-full bg-[#ffb823]/30 blur-3xl"></span>
    @endif
    <div class="relative flex items-start justify-between gap-3">
        <p @class([
            'font-medium',
            'text-white/80' => $esDestacada,
            'text-brand-text-secondary' => ! $esDestacada,
            'text-base' => $isLarge,
            'text-sm' => ! $isLarge,
        ])>{{ $label }}</p>
        <span @class(['flex shrink-0 items-center justify-center rounded-2xl', $p['chip'], 'size-12' => $isLarge, 'size-10' => ! $isLarge])>
            {{ $icon }}
        </span>
    </div>
    <p @class(['relative mt-4 font-display font-extrabold tracking-tight tabular-nums', $p['value'], 'text-4xl sm:text-5xl' => $isLarge, 'text-3xl' => ! $isLarge])>
        <span x-data x-contar>{{ $value }}</span>
        @if ($unit)
            <span @class([
                'font-semibold',
                'text-white/70' => $esDestacada,
                'text-brand-text-secondary' => ! $esDestacada,
                'text-xl' => $isLarge,
                'text-base' => ! $isLarge,
            ])>{{ $unit }}</span>
        @endif
    </p>
    @isset($pie)
        <div class="relative mt-3">{{ $pie }}</div>
    @endisset
</x-card>
