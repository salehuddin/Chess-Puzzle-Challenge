{{--
    A line pointing to the public trust pages; nothing at all while none is public.

    Props:
        pages (array) — page keys to link to.
        lead  (string) — text before the links.
--}}
@props(['pages', 'lead'])

@if(($links = \App\Support\Legal::publicPages($pages)) !== [])
    <p {{ $attributes->class('text-center text-sm text-neutral-600') }}>
        {{ $lead }}
        @foreach($links as $page => $title)
            @if(! $loop->first) and @endif
            <a href="{{ route('legal.'.$page) }}" target="_blank" class="inline-block py-1 font-medium text-neutral-900 underline">{{ Str::lower($title) }}</a>@if($loop->last).@endif
        @endforeach
    </p>
@endif
