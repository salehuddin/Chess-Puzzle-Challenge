@props(['tone' => 'neutral'])

@php
    $toneClass = match ($tone) {
        'success' => 'badge-success',
        'warning' => 'badge-warning',
        'error' => 'badge-error',
        'brand' => 'border-brand bg-brand text-neutral-900',
        'dark' => 'badge-neutral',
        default => 'border-neutral-300 bg-neutral-100 text-neutral-900',
    };
@endphp

<span {{ $attributes->class(['badge gap-1 whitespace-nowrap text-xs font-semibold', $toneClass]) }}>{{ $slot }}</span>
