@props(['title' => '', 'icon' => ''])

<div {{ $attributes->class('rounded-2xl bg-white px-6 py-12 text-center ring-1 ring-neutral-900/10') }}>
    @if ($icon !== '')
        <div class="mx-auto mb-4 grid h-14 w-14 place-items-center rounded-2xl bg-brand text-2xl text-neutral-900" aria-hidden="true">{{ $icon }}</div>
    @endif

    @if ($title !== '')
        <h2 class="text-xl font-bold text-neutral-900">{{ $title }}</h2>
    @endif

    @if ($slot->isNotEmpty())
        <div class="mx-auto mt-2 max-w-md text-neutral-600">{{ $slot }}</div>
    @endif

    @isset($actions)
        <div class="mt-6 flex flex-wrap justify-center gap-3">{{ $actions }}</div>
    @endisset
</div>
