{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- SECTION 11: REVIEWS — real public player reviews only             --}}
{{-- Hidden entirely when there are none                                --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
@if($reviews->isNotEmpty())
<section id="testimonials" class="bg-white py-12 lg:py-20 relative overflow-hidden">
    <div class="absolute inset-0 bg-radial-brand-tl pointer-events-none" aria-hidden="true"></div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <div class="reveal text-center mb-8 lg:mb-12 max-w-2xl mx-auto">
            <span class="inline-block text-neutral-500 font-bold text-xs uppercase tracking-[0.2em] mb-3">From Our Solvers</span>
            <h2 class="font-display text-3xl lg:text-5xl font-black text-neutral-900">Player reviews</h2>
        </div>

        @php $singleReview = $reviews->count() === 1; @endphp

        <div class="{{ $singleReview ? 'flex justify-center' : 'grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3' }} gap-6">
            @foreach($reviews as $review)
                {{-- Phones show the first three. --}}
                <div class="reveal {{ $singleReview ? 'w-full max-w-md' : '' }} {{ $loop->index > 2 ? 'max-sm:hidden!' : '' }} bg-neutral-900 text-white rounded-2xl p-5 ring-1 ring-white/10 hover:ring-brand/40 transition-shadow duration-200 flex flex-col">
                    @if($review->platform_rating)
                        <div class="flex items-center gap-1 mb-3" aria-label="{{ $review->platform_rating }} out of 5">
                            @for($i = 1; $i <= 5; $i++)
                                <span aria-hidden="true" class="text-sm {{ $i <= $review->platform_rating ? 'text-brand' : 'text-white/20' }}">★</span>
                            @endfor
                        </div>
                    @endif

                    @if($review->title)
                        <h3 class="font-display font-bold text-base mb-2">{{ $review->title }}</h3>
                    @endif

                    <blockquote class="text-white/90 text-sm leading-relaxed mb-4 flex-1 italic whitespace-pre-line">"{{ $review->body }}"</blockquote>

                    <div class="pt-4 border-t border-white/10">
                        <p class="font-bold text-sm">— {{ \Illuminate\Support\Str::of($review->user?->name)->squish()->before(' ') }}</p>
                        <p class="text-xs text-white/70">{{ $review->challenge?->name }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif
