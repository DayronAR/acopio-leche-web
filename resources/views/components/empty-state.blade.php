@props(['title', 'description', 'actionLabel' => null, 'actionHref' => null, 'actionWire' => null])

<div class="flex flex-col items-center gap-3 px-4 py-12 text-center">
    <span class="flex size-12 items-center justify-center rounded-full bg-brand-dark/10 text-brand-dark">
        {{ $icon ?? '' }}
    </span>

    <div class="max-w-sm space-y-1">
        <p class="font-display text-sm font-bold text-brand-text">{{ $title }}</p>
        <p class="text-sm text-brand-text-secondary">{{ $description }}</p>
    </div>

    @if ($actionLabel && $actionHref)
        <a
            href="{{ $actionHref }}"
            wire:navigate
            class="mt-1 inline-flex items-center justify-center gap-2 rounded-full bg-brand-dark px-5 py-2.5 text-sm font-semibold text-white dark:text-brand-bg transition hover:bg-brand-dark-hover"
        >
            {{ $actionLabel }}
        </a>
    @elseif ($actionLabel && $actionWire)
        <button
            type="button"
            wire:click="{{ $actionWire }}"
            class="mt-1 inline-flex items-center justify-center gap-2 rounded-full bg-brand-dark px-5 py-2.5 text-sm font-semibold text-white dark:text-brand-bg transition hover:bg-brand-dark-hover"
        >
            {{ $actionLabel }}
        </button>
    @endif
</div>
