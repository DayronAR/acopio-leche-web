@props(['color' => 'neutral'])

@php
    $colors = [
        'success' => 'bg-brand-medium/10 text-brand-medium',
        'pending' => 'bg-brand-amber-soft text-brand-amber-text',
        'danger' => 'bg-brand-red-soft text-brand-red',
        'neutral' => 'bg-brand-text/5 text-brand-text/70',
    ];
@endphp

<span {{ $attributes->class([
    'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold',
    $colors[$color] ?? $colors['neutral'],
]) }}>
    <span class="size-1.5 rounded-full bg-current"></span>
    {{ $slot }}
</span>
