@props(['variant' => 'primary', 'type' => 'button'])

@php
    $variants = [
        'primary' => 'bg-brand-amber text-[#1c2a1b] shadow-sm hover:brightness-95 hover:shadow-md focus-visible:outline-brand-amber',
        'secondary' => 'bg-superficie text-brand-dark border border-brand-light hover:bg-brand-bg focus-visible:outline-brand-dark',
        'dark' => 'bg-brand-dark text-white dark:text-brand-bg hover:bg-brand-dark-hover focus-visible:outline-brand-dark',
        'danger' => 'bg-brand-red text-white hover:brightness-110 focus-visible:outline-brand-red',
    ];
@endphp

<button
    type="{{ $type }}"
    {{ $attributes->class([
        'inline-flex items-center justify-center gap-2 rounded-full px-5 py-2.5 text-sm font-semibold',
        'transition duration-200 active:scale-[0.97] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2',
        'disabled:opacity-50 disabled:cursor-not-allowed',
        $variants[$variant] ?? $variants['primary'],
    ]) }}
>
    {{ $slot }}
</button>
