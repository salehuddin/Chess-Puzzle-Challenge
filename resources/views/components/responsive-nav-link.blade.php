@props(['active' => false])

<a @if ($active) aria-current="page" @endif {{ $attributes->class([
    'flex min-h-10 items-center rounded-lg border-l-4 px-3 text-sm',
    'border-brand bg-neutral-100 font-semibold text-neutral-900' => $active,
    'border-transparent font-medium text-neutral-700 hover:bg-neutral-100 hover:text-neutral-900' => ! $active,
]) }}>
    {{ $slot }}
</a>
