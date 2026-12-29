@props(['onDark' => false])

<a href="{{ url('/') }}" {{ $attributes->class('inline-flex min-h-10 items-center gap-2.5') }}>
    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-brand text-neutral-900">
        <svg class="h-7 w-7" viewBox="0 0 64 64" fill="currentColor" aria-hidden="true"><path d="M32 10a9 9 0 0 1 5.6 16.05H41v5h-4.6c.5 6.4 2.6 10.9 6.6 13.95V49h4v6H17v-6h4v-4c4-3.05 6.1-7.55 6.6-13.95H23v-5h3.4A9 9 0 0 1 32 10z"/></svg>
    </span>
    <span @class([
        'font-display text-base font-bold leading-tight sm:text-lg',
        'text-white' => $onDark,
        'text-neutral-900' => ! $onDark,
    ])>Chess Puzzle <span @class(['text-brand' => $onDark])>Challenge</span></span>
</a>
