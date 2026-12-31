{{-- Final call to action. With nothing to join, it points back to the puzzle, not to an empty list. --}}
@php
    // Signing up only makes sense when there is something to join.
    $canJoin = $hasChallenges && ($paymentsOpen || $freeChallenge !== null);
@endphp
<section class="bg-brand text-neutral-900 py-14 lg:py-24 relative overflow-hidden">
    <div class="absolute inset-0 bg-brand-grid pointer-events-none" aria-hidden="true"></div>

    <div class="relative max-w-3xl mx-auto px-4 sm:px-6 text-center">
        <h2 class="reveal font-display text-3xl lg:text-6xl font-black mb-4 leading-[1.1] tracking-tight">
            {{ $canJoin ? ($paymentsOpen ? 'Ready to Earn Your First Medal?' : 'Ready for your first challenge?') : 'Keep your tactics sharp.' }}
        </h2>
        <p class="reveal text-neutral-900/70 lg:text-xl leading-relaxed mb-8 max-w-2xl mx-auto" style="--reveal-delay: 80ms;">
            {{ match (true) {
                $canJoin => 'Solve puzzles and build your collection, one challenge at a time.',
                $hasChallenges => 'The puzzles at the top of this page are yours to try.',
                default => 'Our first challenge is on its way.',
            } }}
        </p>
        <div class="reveal flex flex-col sm:flex-row gap-3 justify-center" style="--reveal-delay: 160ms;">
            @if (! $hasChallenges)
                <a href="#puzzle" id="btn-cta-puzzle" class="btn btn-primary btn-lg">Try a puzzle</a>
            @else
                @guest
                    @if ($canJoin)
                        <a href="{{ route('register') }}" id="btn-cta-register" class="btn btn-primary btn-lg">Get started</a>
                    @else
                        <a href="#puzzle" id="btn-cta-puzzle" class="btn btn-primary btn-lg">Try a puzzle</a>
                    @endif
                    <a href="{{ url('/challenges') }}" id="btn-cta-browse" class="btn btn-outline btn-lg border-neutral-900">Browse challenges</a>
                @else
                    <a href="{{ url('/challenges') }}" id="btn-cta-challenges" class="btn btn-primary btn-lg">Browse challenges</a>
                @endguest
            @endif
        </div>
    </div>
</section>
