{{--
    Hero section for the public Challenge page.

    Props:
        name        (string)        — challenge name (h1).
        challenge   (object)        — challenge model, used for the level badge.
        description (string)        — already-rendered safe HTML for the lead paragraph.
        hasDescription (bool)       — whether to render the description at all.
        backHref    (string)        — URL for the back link (default: route('challenges.index')).
        backLabel   (string)        — text for the back link.
        posterImageUrl (string|null)— hero background poster (covers the section with low opacity).
        badgePuzzles (int)          — count of puzzles (rendered in a secondary badge).
        orderLabel  (string)        — "Solve in order" / "Any order".
        mediaImages (array)         — list of media carousel image URLs (poster + medal + gallery).
        awardsMedal (bool)          — true for paid challenges (medal + shipping shown); false = sticker only.

    Slot: extra badges (e.g. "Early access").
--}}
@props([
    'name' => '',
    'challenge' => null,
    'description' => '',
    'hasDescription' => false,
    'backHref' => null,
    'backLabel' => 'Back to Challenges',
    'posterImageUrl' => null,
    'badgePuzzles' => 0,
    'orderLabel' => '',
    'mediaImages' => [],
    'awardsMedal' => true,
])

@php
    $backHref ??= \Illuminate\Support\Facades\Route::has('challenges.index')
        ? route('challenges.index')
        : url('/challenges');
@endphp

<section class="relative overflow-hidden bg-neutral-900 text-white">
    @if($posterImageUrl)
        <img src="{{ $posterImageUrl }}" alt="" aria-hidden="true" class="absolute inset-0 h-full w-full object-cover opacity-60">
    @endif

    <div class="absolute inset-0 bg-gradient-to-br from-neutral-950/80 via-neutral-900/60 to-neutral-900/40"></div>
    <div class="absolute inset-0 bg-chess-pattern opacity-[0.04]"></div>

    <div class="relative mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
        <a href="{{ $backHref }}" class="mb-6 inline-flex items-center gap-2 text-sm font-semibold text-white/80 transition hover:text-white">
            <span aria-hidden="true">←</span>
            <span>{{ $backLabel }}</span>
        </a>

        <div class="grid grid-cols-1 gap-10 lg:grid-cols-5 lg:items-center">
            <div class="lg:col-span-3">
                <div class="mb-5 flex flex-wrap items-center gap-2.5">
                    @if($challenge)
                        <x-ui.level-badge :challenge="$challenge" class="px-3 py-3" />
                    @endif

                    <span class="badge badge-outline border-white/30 px-3 py-3 text-white/90">
                        {{ $badgePuzzles }} {{ \Illuminate\Support\Str::plural('puzzle', $badgePuzzles) }}
                    </span>

                    @if($orderLabel !== '')
                        <span class="badge badge-outline border-white/30 px-3 py-3 text-white/90">
                            {{ $orderLabel }}
                        </span>
                    @endif

                    {{ $slot }}
                </div>

                <h1 class="font-display text-4xl font-black leading-[1.05] text-white sm:text-5xl lg:text-6xl">
                    {{ $name }}
                </h1>

                @if($hasDescription)
                    <div class="prose prose-invert mt-5 max-w-2xl text-base leading-relaxed text-neutral-200 lg:text-lg">
                        {!! $description !!}
                    </div>
                @endif

                <div class="mt-8 flex flex-wrap items-center gap-3 text-sm text-white/80">
                    @if($awardsMedal)
                        <span class="inline-flex items-center gap-2">
                            <span class="h-1.5 w-1.5 rounded-full bg-brand"></span>
                            Physical medal shipped
                        </span>
                        <span class="text-white/40" aria-hidden="true">·</span>
                        <span class="inline-flex items-center gap-2">
                            <span class="h-1.5 w-1.5 rounded-full bg-brand"></span>
                            Sticker on completion
                        </span>
                        <span class="text-white/40" aria-hidden="true">·</span>
                        <span class="inline-flex items-center gap-2">
                            <span class="h-1.5 w-1.5 rounded-full bg-brand"></span>
                            Shipped within Malaysia
                        </span>
                    @else
                        <span class="inline-flex items-center gap-2">
                            <span class="h-1.5 w-1.5 rounded-full bg-brand"></span>
                            Digital sticker on completion
                        </span>
                    @endif
                </div>
            </div>

            <div class="lg:col-span-2">
                <x-challenge.media-carousel
                    :images="$mediaImages"
                    :alt="$name.' gallery'"
                    aspect="aspect-square"
                />
            </div>
        </div>
    </div>
</section>
