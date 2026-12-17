@props(['label' => null, 'error' => null])

<div>
    @if ($label)
        <label @if($attributes->get('id')) for="{{ $attributes->get('id') }}" @endif class="mb-1.5 block text-sm font-medium text-brand-text">
            {{ $label }}
        </label>
    @endif

    <input {{ $attributes->class([
        'block w-full rounded-xl border bg-superficie px-3.5 py-2.5 text-sm text-brand-text placeholder:text-brand-text/40 transition',
        'focus:outline-none focus:ring-2 focus:ring-brand-medium/40 focus:border-brand-medium',
        'border-brand-red' => $error,
        'border-brand-text/15' => ! $error,
    ]) }} />

    @if ($error)
        <p class="mt-1.5 text-xs font-medium text-brand-red">{{ $error }}</p>
    @endif
</div>
