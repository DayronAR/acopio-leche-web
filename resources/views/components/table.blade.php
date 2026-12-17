<div class="content-scroll overflow-x-auto rounded-3xl border border-brand-light bg-superficie shadow-tarjeta">
    <table {{ $attributes->class('min-w-full divide-y divide-brand-light text-sm') }}>
        @isset($head)
            <thead class="bg-brand-bg/70 text-left text-xs font-semibold uppercase tracking-wide text-brand-text-secondary">
                {{ $head }}
            </thead>
        @endisset
        <tbody class="divide-y divide-brand-light [&>tr]:transition-colors [&>tr:hover]:bg-brand-bg/60">
            {{ $slot }}
        </tbody>
    </table>
</div>
