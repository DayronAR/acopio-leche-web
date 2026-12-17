@props(['padded' => true, 'elevable' => false])

<div {{ $attributes->class([
    'bg-superficie rounded-3xl border border-brand-light shadow-tarjeta',
    'elevable' => $elevable,
    'p-6' => $padded,
]) }}>
    {{ $slot }}
</div>
