<x-marketing-layout :title="$user->name . ' — Chess Puzzle Challenge'">
    <div class="max-w-4xl mx-auto py-12 px-4 sm:px-6 lg:px-8">

        {{-- Profile Header --}}
        <div class="mb-10 flex flex-col items-center gap-6 sm:flex-row sm:items-start sm:gap-8">
            {{-- Avatar --}}
            <div class="shrink-0">
                @if($user->avatar)
                    <img src="{{ Storage::url($user->avatar) }}" alt="{{ $user->name }}" class="w-28 h-28 rounded-full object-cover border-4 border-white shadow-warm-lg" />
                @else
                    <div class="w-28 h-28 rounded-full bg-neutral-900 flex items-center justify-center text-white font-bold text-4xl border-4 border-white shadow-warm-lg" aria-hidden="true">
                        {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                    </div>
                @endif
            </div>

            {{-- Info --}}
            <div class="w-full min-w-0 flex-1 break-words text-center sm:text-left">
                <x-ui.page-header class="mb-0!" eyebrow="Player profile" :title="$user->name" :subtitle="'@'.$user->username" />
                <p class="mt-2 text-xs text-neutral-600">Member since {{ $user->created_at->format('F Y') }}</p>

                @if($user->bio)
                    <p class="mt-4 max-w-lg leading-relaxed text-neutral-700">{{ $user->bio }}</p>
                @endif
            </div>
        </div>

        {{-- Stat Counters --}}
        <div class="mb-12 grid grid-cols-3 gap-2 sm:gap-4">
            @foreach ([
                [$completedChallengesCount, 'Challenges completed'],
                [$solvedPuzzlesCount, 'Puzzles solved'],
                [$stickersCount, 'Stickers earned'],
            ] as [$count, $label])
                <x-ui.card class="px-2 text-center sm:px-6">
                    <p class="font-display text-3xl font-black text-neutral-900">{{ $count }}</p>
                    <p class="mt-1 text-xs text-neutral-600 sm:text-sm">{{ $label }}</p>
                </x-ui.card>
            @endforeach
        </div>

        {{-- Earned Stickers --}}
        @if($user->stickers->isNotEmpty())
            <div class="mb-12">
                <h2 class="mb-4 text-xl font-bold text-neutral-900">Earned stickers</h2>
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach($user->stickers as $sticker)
                        <x-ui.card class="flex flex-col items-center px-4 text-center">
                            @if($sticker->challenge->sticker_artwork)
                                <img src="{{ Storage::url($sticker->challenge->sticker_artwork) }}" alt="{{ $sticker->challenge->name }}" class="w-24 h-24 object-contain mb-3 drop-shadow-lg" />
                            @else
                                <div class="mb-3 grid h-24 w-24 place-items-center rounded-full bg-brand text-4xl text-neutral-900" aria-hidden="true">♞</div>
                            @endif
                            <p class="text-sm font-semibold text-neutral-800">{{ $sticker->challenge->name }}</p>
                            @if($sticker->unlocked_at)
                                <p class="mt-1 text-xs text-neutral-600">{{ $sticker->unlocked_at->format('M Y') }}</p>
                            @endif
                        </x-ui.card>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Completed Challenges --}}
        @if($user->enrollments->isNotEmpty())
            <div class="mb-12">
                <h2 class="mb-4 text-xl font-bold text-neutral-900">Completed challenges</h2>
                <div class="space-y-3">
                    @foreach($user->enrollments as $enrollment)
                        <a href="{{ $enrollment->challenge->publicUrl() }}" class="group block rounded-2xl">
                            <x-ui.card class="flex items-center justify-between gap-3 py-4 transition-[translate,box-shadow] duration-200 group-hover:-translate-y-1 group-hover:ring-neutral-900/40">
                                <div class="flex min-w-0 items-center gap-3">
                                    @if($enrollment->challenge->sticker_artwork)
                                        <img src="{{ Storage::url($enrollment->challenge->sticker_artwork) }}" alt="" class="w-10 h-10 object-contain" />
                                    @endif
                                    <div class="min-w-0">
                                        <p class="font-semibold text-neutral-900 group-hover:underline">{{ $enrollment->challenge->name }}</p>
                                        <p class="text-xs text-neutral-600">Completed {{ $enrollment->completed_at?->format('M d, Y') }}</p>
                                    </div>
                                </div>
                                <svg class="w-4 h-4 shrink-0 text-neutral-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </x-ui.card>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Empty state --}}
        @if($user->stickers->isEmpty() && $user->enrollments->isEmpty())
            <x-ui.empty-state title="Nothing earned yet" icon="♟">
                This player hasn't completed any challenges yet.
                <x-slot:actions>
                    <a href="{{ url('/challenges') }}" class="btn btn-primary">Browse challenges</a>
                </x-slot:actions>
            </x-ui.empty-state>
        @endif
    </div>
</x-marketing-layout>
