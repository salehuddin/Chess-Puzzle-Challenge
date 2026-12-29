@props(['status'])

@if ($status)
    <div role="status" {{ $attributes->merge(['class' => 'rounded-xl border border-neutral-200 border-l-4 border-l-brand bg-white px-4 py-3 text-sm font-medium text-neutral-800']) }}>
        {{ $status }}
    </div>
@endif
