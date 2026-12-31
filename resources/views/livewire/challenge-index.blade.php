<x-slot name="title">Browse Challenges — Chess Puzzle Challenge</x-slot>

@php
    use Illuminate\Support\Str;
@endphp

<div>
    {{-- Hero band ------------------------------------------------------- --}}
    <section class="bg-white pt-16 pb-12 lg:pt-20 lg:pb-16 border-b border-neutral-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <span class="inline-block text-neutral-500 font-bold text-xs uppercase tracking-[0.2em] mb-3">All Challenges</span>
            <h1 class="font-display text-4xl lg:text-5xl font-black text-neutral-900 mb-4">Browse Challenges</h1>
            <p class="text-lg text-neutral-600 max-w-2xl mx-auto">
                {{ $anyComingSoon ? 'Filter by difficulty.' : 'Filter by difficulty or grab a bundle deal for multiple challenges.' }}
                Paid challenges earn a physical medal; free ones earn a digital sticker.
                @if($anyComingSoon)
                    Paid challenges and bundles aren't open yet.
                @endif
            </p>
        </div>
    </section>

    {{-- Filters + grid --------------------------------------------------- --}}
    <section class="bg-white py-12 lg:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Filter pills --}}
            <div class="flex flex-wrap gap-2 justify-center mb-12">
                <button wire:click="$set('filter', 'all')" aria-pressed="{{ $filter === 'all' ? 'true' : 'false' }}" class="btn rounded-full px-6 {{ $filter === 'all' ? 'btn-primary' : 'btn-outline' }}">
                    All challenges
                </button>
                <button wire:click="$set('filter', 'beginner')" aria-pressed="{{ $filter === 'beginner' ? 'true' : 'false' }}" class="btn rounded-full px-6 gap-2 {{ $filter === 'beginner' ? 'btn-primary' : 'btn-outline' }}">
                    🌱 Beginner
                </button>
                <button wire:click="$set('filter', 'intermediate')" aria-pressed="{{ $filter === 'intermediate' ? 'true' : 'false' }}" class="btn rounded-full px-6 gap-2 {{ $filter === 'intermediate' ? 'btn-primary' : 'btn-outline' }}">
                    ⚡ Intermediate
                </button>
                <button wire:click="$set('filter', 'advanced')" aria-pressed="{{ $filter === 'advanced' ? 'true' : 'false' }}" class="btn rounded-full px-6 gap-2 {{ $filter === 'advanced' ? 'btn-primary' : 'btn-outline' }}">
                    🔥 Advanced
                </button>
            </div>

            @php
                $challengeCount = $challenges->count();
                $fewChallenges = $challengeCount > 0 && $challengeCount < 3;
                $cardWidth = $fewChallenges ? 'w-full md:w-[calc(50%-0.75rem)] lg:w-[calc((100%-4rem)/3)]' : '';
                $gridClass = match (true) {
                    $fewChallenges => 'flex flex-wrap justify-center',
                    $challengeCount === 4 => 'grid grid-cols-1 md:grid-cols-2',
                    default => 'grid grid-cols-1 md:grid-cols-3',
                };
            @endphp

            <h2 class="sr-only">Challenges</h2>

            {{-- Challenges grid (light panel) --}}
            <div class="rounded-3xl bg-neutral-50 px-4 py-8 sm:px-8 sm:py-10">
                @if($challenges->isEmpty())
                    <x-ui.empty-state title="No challenges found" icon="♟">
                        @if($filter === 'all')
                            No challenges are open right now — check back soon.
                        @else
                            No {{ $filter }} challenges right now.
                            <button type="button" wire:click="$set('filter', 'all')" class="link font-semibold text-neutral-900">Show all challenges</button>
                        @endif
                    </x-ui.empty-state>
                @else
                    <div class="{{ $gridClass }} gap-6 lg:gap-8">
                        @foreach($challenges as $challenge)
                            @php
                                $displayPuzzleCount = (int) ($challenge->puzzles_count ?? $challenge->puzzle_count ?? 0);
                                $enrollmentStatus = $enrollmentStatuses[$challenge->id] ?? null;
                                $enrollmentLabel = match($enrollmentStatus) {
                                    'active' => 'In Progress',
                                    'completed' => 'Completed',
                                    'pending' => 'Payment Pending',
                                    default => null,
                                };
                                $enrollmentTone = match($enrollmentStatus) {
                                    'active' => 'brand',
                                    'completed' => 'success',
                                    'pending' => 'warning',
                                    default => null,
                                };
                            @endphp
                            <div wire:key="challenge-{{ $challenge->id }}" class="{{ $cardWidth }} bg-white rounded-2xl ring-1 ring-neutral-900/10 overflow-hidden shadow-warm hover:-translate-y-1 hover:shadow-warm-lg transition-[translate,box-shadow] duration-200 flex flex-col">
                                @if($challenge->poster_image)
                                    <div class="h-40 relative overflow-hidden">
                                        <img src="{{ asset('storage/'.$challenge->poster_image) }}" alt="{{ $challenge->name }}" class="h-full w-full object-cover">
                                        <div class="absolute inset-0 bg-gradient-to-t from-black/50 to-transparent"></div>
                                        <div class="absolute bottom-3 left-5">
                                            <x-ui.level-badge :challenge="$challenge" />
                                        </div>
                                        @if($enrollmentLabel)
                                            <div class="absolute top-3 right-3">
                                                <x-ui.badge :tone="$enrollmentTone">
                                                    @if($enrollmentStatus === 'completed')
                                                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                                    @elseif($enrollmentStatus === 'active')
                                                        <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                                    @endif
                                                    {{ $enrollmentLabel }}
                                                </x-ui.badge>
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    <div class="h-28 relative bg-neutral-900 flex items-center justify-center">
                                        <span class="text-3xl text-brand" aria-hidden="true">♟</span>
                                        <div class="absolute bottom-3 left-5">
                                            <x-ui.level-badge :challenge="$challenge" />
                                        </div>
                                        @if($enrollmentLabel)
                                            <div class="absolute top-3 right-3">
                                                <x-ui.badge :tone="$enrollmentTone">
                                                    @if($enrollmentStatus === 'completed')
                                                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                                    @elseif($enrollmentStatus === 'active')
                                                        <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                                    @endif
                                                    {{ $enrollmentLabel }}
                                                </x-ui.badge>
                                            </div>
                                        @endif
                                    </div>
                                @endif

                                <div class="p-6 flex flex-col flex-1">
                                    <h3 class="font-display text-xl font-bold text-neutral-900 mb-2">{{ $challenge->name }}</h3>
                                    <p class="text-neutral-600 text-sm mb-4 line-clamp-3 flex-1">{{ $challenge->description }}</p>

                                    <div class="grid grid-cols-2 gap-y-2 mb-5 text-sm text-neutral-600">
                                        <div class="flex items-center gap-2"><span>♟</span> <strong>{{ $displayPuzzleCount }}</strong> puzzles</div>
                                        @if($challenge->awardsMedal())
                                            <div class="flex items-center gap-2"><span>🏅</span> Physical medal</div>
                                        @else
                                            <div class="flex items-center gap-2"><span>✦</span> Digital sticker</div>
                                        @endif
                                    </div>

                                    <div class="flex items-center justify-between mb-5 pt-4 border-t border-neutral-100">
                                        <x-ui.price :myr="$challenge->price_myr" :usd="$challenge->price_usd" />
                                        @if(! $isStaff && $enrollmentStatus === null && $challenge->isComingSoon())
                                            <x-ui.badge>Coming soon</x-ui.badge>
                                        @endif
                                    </div>

                                    <a href="{{ url('/challenges/'.$challenge->slug) }}" class="btn btn-primary w-full gap-2">
                                        @if($enrollmentStatus === 'active')
                                            Continue playing →
                                        @elseif($enrollmentStatus === 'pending')
                                            Complete payment →
                                        @else
                                            View challenge →
                                        @endif
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- Bundles ---------------------------------------------------------- --}}
    @if($bundles->isNotEmpty())
        <section id="bundles" class="py-20 lg:py-28 bg-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-12">
                    <span class="inline-block text-neutral-500 font-bold text-xs uppercase tracking-[0.2em] mb-3">Buy Together</span>
                    <h2 class="font-display text-4xl lg:text-5xl font-black text-neutral-900">Challenge Bundles</h2>
                </div>

                @php $singleBundle = $bundles->count() === 1; @endphp

                <div class="{{ $singleBundle ? 'max-w-md mx-auto' : 'grid grid-cols-1 md:grid-cols-2 gap-6 lg:gap-8 max-w-4xl mx-auto' }}">
                    @foreach($bundles as $bundle)
                        @php
                            $bundleChallengeIds = $bundle->challenges->pluck('id')->all();
                            $ownedCount = collect($bundleChallengeIds)->filter(fn ($id) => isset($enrollmentStatuses[$id]))->count();
                            $bundleComingSoon = ! $isStaff && $bundle->isComingSoon();
                        @endphp
                        <div wire:key="bundle-{{ $bundle->id }}" class="relative bg-white rounded-2xl ring-1 ring-neutral-900/10 shadow-warm overflow-hidden hover:shadow-warm-lg hover:-translate-y-1 transition-[translate,box-shadow] duration-200 p-8 flex flex-col">
                            {{-- Saving ribbon, only when the bundle is really cheaper --}}
                            @if($bundle->savingMyr() > 0)
                                <div class="-mr-8 -mt-3 mb-4 self-end bg-neutral-900 text-brand text-xs font-black px-4 py-1.5 rounded-l-full uppercase tracking-wider">
                                    🎉 Save RM {{ number_format($bundle->savingMyr(), 2) }}
                                </div>
                            @endif

                            <div class="flex items-center gap-3 mb-3">
                                <div class="w-10 h-10 rounded-xl bg-neutral-100 flex items-center justify-center text-xl">🎁</div>
                                <h3 class="font-display text-2xl font-bold text-neutral-900">{{ $bundle->name }}</h3>
                            </div>
                            <p class="text-neutral-600 text-sm mb-6 flex-1">{{ $bundle->description }}</p>

                            <div class="mb-6 pb-6 border-b border-neutral-100">
                                <p class="text-xs font-bold text-neutral-600 uppercase tracking-wider mb-3">Includes</p>
                                <div class="space-y-2">
                                    @foreach($bundle->challenges as $c)
                                        @php $cStatus = $enrollmentStatuses[$c->id] ?? null; @endphp
                                        <div class="flex items-center gap-2 text-sm font-medium text-neutral-700">
                                            @if($cStatus)
                                                <svg class="w-4 h-4 text-neutral-900 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                <span>{{ $c->name }}</span>
                                                <span class="text-xs text-neutral-600">({{ $cStatus === 'completed' ? 'completed' : 'enrolled' }})</span>
                                            @else
                                                <svg class="w-4 h-4 text-neutral-900 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                                <span>{{ $c->name }}</span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                                @if($ownedCount > 0)
                                    <p class="mt-3 text-xs text-neutral-900 bg-neutral-50 border-l-4 border-brand px-3 py-2 rounded-r">
                                        You already own {{ $ownedCount }} of {{ count($bundleChallengeIds) }} challenges in this bundle.
                                    </p>
                                @endif
                            </div>

                            <div class="flex items-center justify-between gap-4">
                                <x-ui.price :myr="$bundle->price_myr" :usd="$bundle->price_usd" size="lg" />
                                @if($bundleComingSoon)
                                    <x-ui.badge>Coming soon</x-ui.badge>
                                @else
                                    <a href="{{ route('bundles.enroll', $bundle) }}" class="btn btn-primary px-6">Buy bundle</a>
                                @endif
                            </div>
                            @if($bundleComingSoon)
                                <x-challenge.try-link :free="$freeChallenge" class="btn-outline mt-4 w-full" />
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</div>
