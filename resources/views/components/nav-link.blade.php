@props(['active' => false])

<a @if ($active) aria-current="page" @endif {{ $attributes->class([
    'inline-flex min-h-10 items-center whitespace-nowrap border-b-2 text-sm transition-colors duration-150',
    'border-brand font-semibold text-neutral-900' => $active,
    'border-transparent font-medium text-neutral-600 hover:border-neutral-300 hover:text-neutral-900' => ! $active,
]) }}>
    {{ $slot }}
</a>
