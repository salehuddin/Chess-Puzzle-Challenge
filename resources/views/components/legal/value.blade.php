{{--
    One value from config/legal.php, or a mark. A public page never has a
    missing value, so marks only ever appear in a draft.
--}}
@props(['field'])

@php
    $value = \App\Support\Legal::value($field);
    $label = \App\Support\Legal::FIELDS[$field]['label'];
@endphp

@if($value !== null)
    {{ $value }}
@else
    <mark class="bg-brand px-1 text-neutral-900">[TO FILL IN: {{ $label }}]</mark>
@endif
