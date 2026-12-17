@props(['href', 'active' => false])

<a
    href="{{ $href }}"
    wire:navigate
    {{ $attributes->class([
        'flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium transition',
        'bg-white/10 text-white' => $active,
        'text-white/70 hover:bg-white/5 hover:text-white' => ! $active,
    ]) }}
>
    <span @class(['size-1.5 rounded-full', 'bg-brand-amber' => $active, 'bg-transparent' => ! $active])></span>
    {{ $slot }}
</a>
