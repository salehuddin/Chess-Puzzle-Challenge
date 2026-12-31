{{--
    Status-aware pricing / enrollment card.

    Props (all except userEnrollment are read at render time):
        enrollUrl     (string) — URL to start enrollment.
        registerUrl   (string) — URL for the Register button (guest state).
        loginUrl      (string) — URL for the Sign In button (guest state).
        checkoutUrl   (string|null) — URL for "Complete payment" (pending state).
        playUrl       (string|null) — URL for "Continue playing" (active state).
        trackUrl      (string|null) — URL for "View enrollment" / "View details".
        challengesUrl (string) — URL for "Browse Challenges" / "Next challenge".
        stickerArtworkUrl (string|null) — optional sticker thumbnail.
        priceMyr, priceUsd (numeric|null) — shown to guests and users not yet enrolled.
        userEnrollment (?array{status: 'pending'|'active'|'completed'}) — null = no enrollment.
        isGuest       (bool)   — true if no authenticated user.
        isAdmin       (bool)   — true if the current user is an admin (admin-bypass label).
        variant       (string) — 'default' (light, on white) or 'brand' (dark card, on the brand section).
        awardsMedal   (bool)   — false for free challenges (sticker only; no payment or shipment wording).
        comingSoon    (bool)   — nobody can buy it yet: a badge and no enroll, sign-up or log-in button.
        freeChallenge (?Challenge) — offered instead while coming soon.

    Renders a different heading/sub-text and button set per status.
    No Livewire — the parent passes the resolved URLs in.
--}}
@props([
    'enrollUrl' => '#',
    'registerUrl' => '#',
    'loginUrl' => '#',
    'checkoutUrl' => null,
    'playUrl' => null,
    'trackUrl' => null,
    'challengesUrl' => '#',
    'stickerArtworkUrl' => null,
    'userEnrollment' => null,
    'isGuest' => true,
    'isAdmin' => false,
    'variant' => 'default',
    'priceMyr' => null,
    'priceUsd' => null,
    'awardsMedal' => true,
    'comingSoon' => false,
    'freeChallenge' => null,
])

@php
    $status = $userEnrollment['status'] ?? null;

    $heading = match (true) {
        $status === 'pending'   => $awardsMedal ? 'Complete your payment' : 'Free to play',
        $status === 'active'    => "You're enrolled!",
        $status === 'completed' => 'Challenge completed!',
        default                 => null, // The page section already has this heading.
    };

    $body = match (true) {
        $comingSoon             => "This challenge isn't open yet.",
        $status === 'active'    => "Continue solving puzzles where you left off.",
        $status === 'completed' => $awardsMedal
            ? "You've conquered all puzzles and earned the sticker. Track your medal shipment or browse more challenges."
            : "You've conquered all puzzles and earned the sticker. Browse more challenges.",
        $status === 'pending'   => $awardsMedal
            ? 'Your enrollment was created. Complete payment to unlock the puzzles.'
            : 'Free to play. No payment needed. Start playing right away.',
        default                 => $awardsMedal
            ? ($isGuest ? 'Create an account or log in to enroll.' : 'Enroll to unlock the puzzles.')
            : 'Free to play. No payment needed.'.($isGuest ? ' Create an account or log in to start.' : ''),
    };

    $eyebrow = $status ? 'Enrollment' : ($awardsMedal ? 'One-time payment' : 'Free to play');

    $isBrand = $variant === 'brand';
@endphp

<div @class([
    'overflow-hidden rounded-3xl shadow-warm-lg ring-1',
    'bg-white ring-neutral-900/10' => ! $isBrand,
    'bg-neutral-900 ring-white/10 text-white' => $isBrand,
])>
    <div class="grid grid-cols-1 lg:grid-cols-5 lg:items-center">
        <div class="flex items-start gap-5 p-6 sm:p-8 lg:col-span-3 lg:p-10">
            @if($stickerArtworkUrl)
                <img
                    src="{{ $stickerArtworkUrl }}"
                    alt="Sticker reward"
                    class="hidden h-24 w-24 shrink-0 rounded-2xl object-contain ring-1 ring-neutral-900/10 sm:block"
                >
            @endif
            <div>
                <p @class([
                    'text-xs font-bold uppercase tracking-[0.2em]',
                    'text-neutral-500' => ! $isBrand,
                    'text-brand' => $isBrand,
                ])>{{ $eyebrow }}</p>
                @if($heading)
                    <h2 @class([
                        'mt-1 font-display text-2xl font-black sm:text-3xl',
                        'text-neutral-900' => ! $isBrand,
                        'text-white' => $isBrand,
                    ])>{{ $heading }}</h2>
                @endif
                @if(! $status)
                    <x-ui.price class="mt-1" :myr="$priceMyr" :usd="$priceUsd" :on-dark="$isBrand" size="lg" />
                @endif
                <p @class([
                    'mt-3 max-w-2xl text-sm leading-relaxed sm:text-base',
                    'text-neutral-600' => ! $isBrand,
                    'text-white/80' => $isBrand,
                ])>
                    {{ $body }}
                </p>
            </div>
        </div>

        <div @class([
            'flex flex-col gap-3 p-6 sm:flex-row sm:p-8 lg:col-span-2 lg:items-center lg:justify-end lg:p-10',
            'border-t border-neutral-100' => ! $isBrand,
            'border-t border-white/10' => $isBrand,
        ])>
            @if($comingSoon)
                <x-ui.badge :tone="$isBrand ? 'brand' : 'neutral'" class="self-center">Coming soon</x-ui.badge>
                <x-challenge.try-link :free="$freeChallenge" class="w-full sm:w-auto {{ $isBrand ? 'btn-brand' : 'btn-primary' }}" />
            @elseif($isGuest)
                <a href="{{ $registerUrl }}" @class([
                    'btn w-full sm:w-auto',
                    'btn-brand' => $isBrand,
                    'btn-primary' => ! $isBrand,
                ])>Get started</a>
                <a href="{{ $loginUrl }}" @class([
                    'btn btn-outline w-full sm:w-auto',
                    'border-white/30 text-white hover:bg-white/10' => $isBrand,
                ])>Log in</a>
            @elseif($status === 'pending' && ! $awardsMedal)
                <a href="{{ $enrollUrl }}" @class([
                    'btn w-full sm:w-auto',
                    'btn-brand' => $isBrand,
                    'btn-primary' => ! $isBrand,
                ])>Start for free</a>
            @elseif($status === 'pending' && $checkoutUrl)
                <a href="{{ $checkoutUrl }}" @class([
                    'btn w-full sm:w-auto',
                    'btn-brand' => $isBrand,
                    'btn-primary' => ! $isBrand,
                ])>Complete payment</a>
                @if($trackUrl)
                    <a href="{{ $trackUrl }}" @class([
                        'btn btn-outline w-full sm:w-auto',
                        'btn-primary' => ! $isBrand,
                        'border-white/30 text-white hover:bg-white/10' => $isBrand,
                    ])>View enrollment</a>
                @endif
            @elseif($status === 'active' && $playUrl)
                <a href="{{ $playUrl }}" @class([
                    'btn w-full gap-2 sm:w-auto',
                    'btn-brand' => $isBrand,
                    'btn-primary' => ! $isBrand,
                ])>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1a1 0 0010 9.5v5a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Continue playing
                </a>
                <a href="{{ $challengesUrl }}" @class([
                    'btn btn-outline w-full sm:w-auto',
                    'btn-primary' => ! $isBrand,
                    'border-white/30 text-white hover:bg-white/10' => $isBrand,
                ])>Browse Challenges</a>
            @elseif($status === 'completed' && $trackUrl)
                <a href="{{ $trackUrl }}" @class([
                    'btn w-full sm:w-auto',
                    'btn-brand' => $isBrand,
                    'btn-primary' => ! $isBrand,
                ])>View details</a>
                <a href="{{ $challengesUrl }}" @class([
                    'btn btn-outline w-full sm:w-auto',
                    'btn-primary' => ! $isBrand,
                    'border-white/30 text-white hover:bg-white/10' => $isBrand,
                ])>Next challenge</a>
            @else
                <a href="{{ $enrollUrl }}" @class([
                    'btn w-full sm:w-auto',
                    'btn-brand' => $isBrand,
                    'btn-primary' => ! $isBrand,
                ])>
                    {{ $awardsMedal ? ($isAdmin ? 'Enroll as admin' : 'Enroll now') : 'Start for free' }}
                </a>
            @endif
        </div>
    </div>
</div>
