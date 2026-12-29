<x-slot name="title">Hall of Fame — Chess Puzzle Challenge</x-slot>

@php($collected = $challenges->filter(fn ($challenge) => $earnedAt->has($challenge->id))->count())

<div>
    <x-ui.page-header title="Hall of Fame" subtitle="Your sticker collection. Finish a challenge to add its sticker.">
        @if($challenges->isNotEmpty())
            <x-slot name="actions">
                <x-ui.badge tone="brand">{{ $collected }} of {{ $challenges->count() }} collected</x-ui.badge>
            </x-slot>
        @endif
    </x-ui.page-header>

    @if($challenges->isEmpty())
        <x-ui.empty-state title="No stickers to collect yet" icon="♟">
            There are no challenges available right now. Check back soon.
        </x-ui.empty-state>
    @else
        <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5">
            @foreach($challenges as $challenge)
                @php($isEarned = $earnedAt->has($challenge->id))

                <li wire:key="sticker-{{ $challenge->id }}">
                    <x-ui.card :class="'flex h-full flex-col items-center text-center '.($isEarned ? '' : 'bg-neutral-50!')">
                        <div @class(['mb-4 aspect-square w-full max-w-32', 'opacity-40 grayscale' => ! $isEarned])>
                            @if($challenge->sticker_artwork)
                                <img src="{{ Storage::url($challenge->sticker_artwork) }}" alt="{{ $isEarned ? $challenge->name.' sticker' : '' }}" class="h-full w-full object-contain">
                            @else
                                <div @class([
                                    'grid h-full w-full place-items-center rounded-full text-5xl text-neutral-900',
                                    'bg-brand' => $isEarned,
                                    'bg-neutral-200' => ! $isEarned,
                                ]) aria-hidden="true">♟&#xFE0E;</div>
                            @endif
                        </div>

                        <h2 class="w-full break-words text-base font-bold text-neutral-900">{{ $challenge->name }}</h2>

                        @if($isEarned)
                            <p class="mt-1 text-xs text-neutral-600">Earned {{ $earnedAt->get($challenge->id)->format('M j, Y') }}</p>
                        @else
                            <p class="mt-1 text-xs font-bold uppercase tracking-[0.2em] text-neutral-500">Locked</p>
                            <div class="mt-auto pt-3">
                                <a href="{{ route('challenges.show', $challenge->slug) }}" class="btn btn-outline h-auto min-h-10 py-1" aria-label="View challenge: {{ $challenge->name }}">View challenge</a>
                            </div>
                        @endif
                    </x-ui.card>
                </li>
            @endforeach
        </ul>
    @endif
</div>
