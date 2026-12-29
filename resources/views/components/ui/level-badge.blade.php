@props(['challenge'])

@php
    $name = strtolower((string) $challenge->name);

    [$icon, $label, $tone] = match (true) {
        str_contains($name, 'beginner') => ['🌱', 'Beginner', 'success'],
        str_contains($name, 'intermediate') => ['⚡', 'Intermediate', 'warning'],
        str_contains($name, 'advanced') => ['🔥', 'Advanced', 'error'],
        default => ['♟', 'Challenge', 'neutral'],
    };
@endphp

<x-ui.badge :tone="$tone" {{ $attributes }}><span aria-hidden="true">{{ $icon }}</span>{{ $label }}</x-ui.badge>
