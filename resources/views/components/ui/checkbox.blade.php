@props(['disabled' => false])

{{-- With slot content the box is wrapped in its own label. --}}
@if ($slot->isNotEmpty())
    <label class="inline-flex min-h-6 cursor-pointer items-center gap-2 text-sm text-neutral-700">
        <input type="checkbox" @disabled($disabled) {{ $attributes->class('checkbox checkbox-sm border-neutral-500') }}>
        <span>{{ $slot }}</span>
    </label>
@else
    <input type="checkbox" @disabled($disabled) {{ $attributes->class('checkbox checkbox-sm border-neutral-500') }}>
@endif
