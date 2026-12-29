@props(['title' => '', 'subtitle' => '', 'eyebrow' => ''])

<div {{ $attributes->class('mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between') }}>
    <div class="min-w-0">
        @if ($eyebrow !== '')
            <p class="mb-2 text-xs font-bold uppercase tracking-[0.2em] text-neutral-500">{{ $eyebrow }}</p>
        @endif
        <h1 class="font-display text-3xl font-black text-neutral-900 sm:text-4xl">{{ $title }}</h1>
        @if ($subtitle !== '')
            <p class="mt-2 text-neutral-600">{{ $subtitle }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex flex-wrap items-center gap-3">{{ $actions }}</div>
    @endisset
</div>
