{{-- Challenges from the database and one slim bundle row. Compact rows on phones, poster cards from sm. --}}
@if ($hasChallenges)
<section id="challenges" class="bg-neutral-900 text-white py-12 lg:py-20 relative overflow-hidden">
    <div class="absolute inset-0 bg-chess-pattern-brand-dark-sm pointer-events-none" aria-hidden="true"></div>
    <div class="absolute inset-0 bg-fade-edges-dark pointer-events-none" aria-hidden="true"></div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <div class="reveal flex flex-col md:flex-row md:items-end justify-between mb-8 lg:mb-10 gap-4">
            <div>
                <span class="inline-block text-brand font-bold text-xs uppercase tracking-[0.2em] mb-2">Current Challenges</span>
                <h2 class="font-display text-3xl lg:text-5xl font-black text-white">Earn Your Reward</h2>
                <p class="text-white/70 mt-2 lg:text-lg">Paid challenges earn a unique physical medal shipped within Malaysia; free ones earn a digital sticker.@unless ($paymentsOpen) Paid challenges aren't open yet.@endunless</p>
            </div>
            <a href="{{ url('/challenges') }}" class="btn bg-white text-neutral-900 hover:bg-brand hover:text-neutral-900 shrink-0 border-0 group">
                View All Challenges
                <span class="transition-transform group-hover:translate-x-1">→</span>
            </a>
        </div>

        @php
            $challengeCount = $challenges->count();
            $fewChallenges = $challengeCount <= 4;
            $cardWidth = ! $fewChallenges ? '' : ($challengeCount === 4
                ? 'w-full sm:w-[calc(50%-0.75rem)] lg:w-[calc(50%-1rem)]'
                : 'w-full sm:w-[calc(50%-0.75rem)] lg:w-[calc((100%-4rem)/3)]');
        @endphp

        <div class="{{ $fewChallenges ? 'flex flex-wrap justify-center' : 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3' }} gap-3 sm:gap-6 lg:gap-8">
            @foreach($challenges as $i => $challenge)
                <div class="reveal group relative {{ $cardWidth }} bg-white text-neutral-900 rounded-2xl shadow-warm overflow-hidden ring-1 ring-neutral-900/10 hover:ring-brand/40 hover:-translate-y-1 hover:shadow-warm-lg transition-[translate,box-shadow] duration-200 flex flex-row sm:flex-col"
                     style="--reveal-delay: {{ min($i * 80, 240) }}ms;">

                    {{-- Medal poster --}}
                    <div class="w-24 shrink-0 sm:w-auto sm:h-48 relative bg-neutral-900 overflow-hidden">
                        <div class="absolute inset-0 bg-gradient-to-br from-brand/20 via-neutral-900 to-neutral-900"></div>
                        @if($challenge->poster_image || $challenge->medal_artwork)
                            <img src="{{ asset('storage/'.($challenge->poster_image ?: $challenge->medal_artwork)) }}" alt="" loading="lazy" class="absolute inset-0 h-full w-full object-cover">
                        @elseif($challenge->awardsMedal())
                            <div class="absolute inset-0 flex items-center justify-center text-4xl sm:text-7xl" aria-hidden="true">🏅</div>
                        @else
                            {{-- A sticker, not a medal: free challenges earn no medal. --}}
                            <div class="absolute inset-0 flex items-center justify-center" aria-hidden="true">
                                <span class="grid h-14 w-14 -rotate-6 place-items-center rounded-2xl bg-brand text-4xl text-neutral-900 ring-4 ring-white sm:h-24 sm:w-24 sm:text-6xl">♞&#xFE0E;</span>
                            </div>
                        @endif
                    </div>

                    {{-- Card body --}}
                    <div class="p-4 sm:p-6 flex flex-col flex-1 min-w-0">
                        <div class="mb-2 flex flex-wrap items-center gap-2">
                            <x-ui.level-badge :challenge="$challenge" />
                            <span class="text-xs font-semibold text-neutral-500">{{ $challenge->puzzle_count }} {{ \Illuminate\Support\Str::plural('puzzle', $challenge->puzzle_count) }}</span>
                        </div>
                        <h3 class="font-display text-lg sm:text-xl font-bold text-neutral-900 mb-2 leading-snug">{{ $challenge->name }}</h3>
                        <p class="hidden sm:block text-neutral-500 text-sm leading-relaxed mb-5 line-clamp-2 flex-1">{{ $challenge->description }}</p>

                        <div class="flex flex-wrap items-center justify-between gap-2 sm:mb-5 sm:pt-4 sm:border-t sm:border-neutral-100">
                            <x-ui.price :myr="$challenge->price_myr" :usd="$challenge->price_usd" />
                            @if($challenge->isComingSoon())
                                <x-ui.badge>Coming soon</x-ui.badge>
                            @elseif($challenge->awardsMedal())
                                <span class="badge badge-outline border-neutral-300 text-neutral-600 text-xs">ONE-TIME</span>
                            @else
                                <span class="badge badge-outline border-neutral-300 text-neutral-600 text-xs">Digital sticker</span>
                            @endif
                        </div>

                        {{-- On phones the whole row is the link. --}}
                        <a href="{{ url('/challenges/'.$challenge->slug) }}" id="btn-challenge-{{ $challenge->id }}" class="btn btn-primary w-full max-sm:absolute max-sm:inset-0 max-sm:h-full max-sm:rounded-2xl max-sm:border-transparent max-sm:bg-transparent max-sm:shadow-none max-sm:focus-visible:-outline-offset-4">
                            <span class="max-sm:sr-only">View challenge<span class="sr-only">: {{ $challenge->name }}</span></span>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>

        @if($bundles->isNotEmpty())
            @php $bundle = $bundles->sortByDesc(fn ($bundle) => $bundle->savingMyr())->first(); @endphp
            <div id="bundles" class="reveal mt-4 sm:mt-6 lg:mt-10 scroll-mt-20 flex flex-col lg:flex-row lg:items-center justify-between gap-4 rounded-2xl bg-white p-4 sm:p-6 text-neutral-900">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2 mb-1">
                        <span class="text-xs text-neutral-600 font-semibold uppercase tracking-wider">Bundle</span>
                        @if($bundle->savingMyr() > 0)
                            <x-ui.badge tone="brand">Save RM {{ number_format($bundle->savingMyr(), 2) }}</x-ui.badge>
                        @endif
                        @if($bundle->isComingSoon())
                            <x-ui.badge>Coming soon</x-ui.badge>
                        @endif
                    </div>
                    <h3 class="font-display text-lg sm:text-xl font-black">{{ $bundle->name }}</h3>
                    <p class="hidden sm:block text-neutral-500 text-sm">{{ $bundle->description }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <x-ui.price class="mr-auto" :myr="$bundle->price_myr" :usd="$bundle->price_usd" />
                    @if(! $bundle->isComingSoon() || auth()->user()?->isStaff())
                        <a href="{{ route('bundles.enroll', $bundle) }}" class="btn btn-primary">Buy bundle</a>
                    @endif
                    <a href="{{ url('/challenges#bundles') }}" class="btn btn-outline">All bundles</a>
                </div>
            </div>
        @endif
    </div>
</section>
@else
<section id="challenges" class="bg-neutral-900 text-white py-12 lg:py-16 text-center">
    <div class="reveal mx-auto max-w-xl px-4 sm:px-6">
        <h2 class="font-display text-3xl lg:text-4xl font-black">First challenge coming soon</h2>
        <p class="mt-3 text-white/70">We're preparing it now. Until then, the puzzles above are yours to try.</p>
        <a href="#puzzle" class="btn btn-brand mt-6">Try a puzzle</a>
    </div>
</section>
@endif
