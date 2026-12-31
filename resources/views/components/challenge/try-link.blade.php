{{--
    What to do instead of buying a challenge that is coming soon.

    Props:
        free (?Challenge) — an open free challenge; without one, the home page puzzle is offered.
--}}
@props(['free' => null])

<a href="{{ $free ? route('challenges.show', $free) : url('/') }}" {{ $attributes->class('btn') }}>{{ $free ? 'Try a free challenge' : 'Try a puzzle' }}</a>
