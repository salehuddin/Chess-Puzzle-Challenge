<x-slot name="title">{{ $challenge->name }} — Chess Puzzle Challenge</x-slot>
@if(! $challenge->awardsMedal())
    <x-slot name="description">Free chess puzzle challenge. Solve the puzzles and earn a digital sticker.</x-slot>
@endif

@php
    $levelData = match (true) {
        str_contains(strtolower($challenge->name), 'beginner')     => ['🌱', 'Beginner', 'badge-success'],
        str_contains(strtolower($challenge->name), 'intermediate') => ['⚡', 'Intermediate', 'badge-warning'],
        str_contains(strtolower($challenge->name), 'advanced')     => ['🔥', 'Advanced', 'badge-error'],
        default                                                    => ['♟', 'Challenge', 'badge-primary'],
    };

    $awardsMedal   = $challenge->awardsMedal();
    $rules         = is_array($challenge->rules) ? $challenge->rules : [];
    $puzzleTotal   = max((int) ($challenge->puzzles_count ?? $challenge->puzzle_count ?? 0), 0);
    $timeLimit     = (int) ($rules['time_limit_minutes'] ?? 0);
    $orderLabel    = $challenge->puzzle_navigation_mode?->allowsFreeOrder() ? 'Any order' : 'Solve in order';
    $description   = (string) ($challenge->description ?? '');
    $hasDescription = trim(strip_tags($description)) !== '';
    $termsHtml     = (string) ($challenge->terms_and_conditions ?? '');
    $hasTerms      = trim(strip_tags($termsHtml)) !== '';
    $faqItems      = is_array($challenge->faq) ? $challenge->faq : [];

    // A free challenge must not promise a medal or shipping anywhere on its page.
    if (! $awardsMedal) {
        $faqItems = array_values(array_filter($faqItems, function ($item) {
            $text = is_array($item)
                ? (string) ($item['question'] ?? '').' '.(string) ($item['answer'] ?? '')
                : '';

            return ! preg_match('/\b(medal|medals|ship|ships|shipped|shipping|warehouse|courier|tracking|delivery|delivered)\b/i', $text);
        }));
    }

    // Placeholder FAQ shown when the challenge has no FAQ authored yet.
    $placeholderFaqs = [
        ['question' => 'How do I start the challenge?', 'answer' => 'Once you enroll, open the first puzzle from your dashboard and start solving.'],
        ['question' => 'How long do I have to finish?', 'answer' => 'There is no time limit. Take a week or take a year — your enrollment stays open until you complete every puzzle.'],
        $awardsMedal
            ? ['question' => 'When will I receive my medal?', 'answer' => 'Once you solve the final puzzle, you can request your medal and we will send it from our warehouse. You will receive a tracking number by email when it ships.']
            : ['question' => 'What do I earn when I finish?', 'answer' => 'The moment you solve the final puzzle, your digital sticker unlocks in your Hall of Fame.'],
        ['question' => 'What happens if I get stuck on a puzzle?', 'answer' => 'Use the free hint button if you need a nudge. Any checkmate counts as the solution. After a few wrong tries you can show the solution — it still counts as solved.'],
    ];

    // Nobody can buy it yet, and this viewer has not started.
    $closed = $comingSoon && $userEnrollment === null;

    if ($closed) {
        $placeholderFaqs[0]['answer'] = "This challenge isn't open yet. Once it is and you enroll, open the first puzzle from your dashboard.";
    }

    $faqList = $faqItems !== [] ? $faqItems : $placeholderFaqs;

    if ($closed) {
        array_unshift($faqList, ['question' => 'Can I join this challenge now?', 'answer' => "Not yet. This challenge isn't open, so you can't enroll or pay for it."]);
    }

    $enrollUrl    = route('challenges.enroll', ['challenge' => $challenge], absolute: false);
    $registerUrl  = route('register', ['redirect_to' => $enrollUrl]);
    $loginUrl     = route('login', ['redirect_to' => $enrollUrl]);
    $challengesUrl = route('challenges.index');

    $checkoutUrl = ($userEnrollment['order_id'] ?? null)
        ? route('checkout.show', $userEnrollment['order_id'])
        : null;
    $playUrl = ($userEnrollment['id'] ?? null) ? route('play', $userEnrollment['id']) : null;
    $trackUrl = ($userEnrollment['id'] ?? null) ? route('enrollments.show', $userEnrollment['id']) : null;

    $isGuest = ! auth()->check();
    $isAdmin = auth()->user()?->isAdmin() ?? false;

    $heroMedia = array_values(array_filter([
        $posterImageUrl,
        $awardsMedal ? $medalArtworkUrl : null,
        ...$imageGallery,
    ]));

    $status     = $userEnrollment['status'] ?? null;
    // A finished enrollment keeps its own result, whatever the price is now.
    $medalDue   = $status === 'completed' ? $userEnrollment['earns_medal'] : $awardsMedal;
    $stickyCtaLabel = match (true) {
        $status === 'active'    => 'Continue playing',
        $status === 'pending'   => $awardsMedal ? 'Complete payment' : 'Start for free',
        $status === 'completed' => 'View details',
        default                 => $isGuest
            ? 'Get started'
            : ($awardsMedal ? ($isAdmin ? 'Enroll as admin' : 'Enroll now') : 'Start for free'),
    };
    $stickyCtaHref = match (true) {
        $status === 'active' && $playUrl       => $playUrl,
        $status === 'pending' && ! $awardsMedal => $enrollUrl,
        $status === 'pending' && $checkoutUrl  => $checkoutUrl,
        $status === 'completed' && $trackUrl   => $trackUrl,
        $isGuest                               => $registerUrl,
        default                                => $enrollUrl,
    };
    $stickySecondaryLabel = match (true) {
        $status === null && $isGuest         => 'Log in',
        $status === null                      => 'Browse Challenges',
        $status === 'active'                  => 'Browse Challenges',
        $status === 'pending'                 => 'View enrollment',
        $status === 'completed'               => 'Next challenge',
        default                               => null,
    };
    $stickySecondaryHref = match (true) {
        $status === null && $isGuest         => $loginUrl,
        $status === null                      => $challengesUrl,
        $status === 'active'                  => $challengesUrl,
        $status === 'pending' && $trackUrl    => $trackUrl,
        $status === 'completed'               => $challengesUrl,
        default                               => null,
    };
    $stickyTitle = match (true) {
        $status === 'active'    => "You're enrolled.",
        $status === 'pending'   => $awardsMedal ? 'Finish your enrollment' : 'Free to play',
        $status === 'completed' => 'Challenge completed!',
        default                 => $isGuest ? 'Ready to play?' : 'Ready to start?',
    };
    $stickySubtitle = match (true) {
        $status === 'active'    => 'Pick up where you left off.',
        $status === 'pending'   => $awardsMedal
            ? 'Complete payment to unlock the puzzles.'
            : 'No payment needed. Start playing right away.',
        $status === 'completed' => $medalDue
            ? 'Track your medal shipment or browse more.'
            : 'Your digital sticker is in your Hall of Fame.',
        default                 => $awardsMedal
            ? 'Enroll in this challenge to start solving.'
            : 'Free to play. No payment needed.',
    };

    if ($closed) {
        $stickyCtaLabel = $freeChallenge ? 'Try a free challenge' : 'Try a puzzle';
        $stickyCtaHref = $freeChallenge ? route('challenges.show', $freeChallenge) : url('/');
        $stickySecondaryLabel = 'Browse Challenges';
        $stickySecondaryHref = $challengesUrl;
        $stickyTitle = 'Not open yet';
        $stickySubtitle = "This challenge isn't open yet.";
    }
@endphp

<div>
    @if(! $challenge->isAvailable() && auth()->user()?->isStaff())
        <p class="border-b border-neutral-900/10 bg-brand px-4 py-2 text-center text-sm font-semibold text-neutral-900">{{ $challenge->hiddenReason() }}, only staff can see this</p>
    @endif

    {{-- 1. Hero (black) --------------------------------------------------- --}}
    <x-challenge.hero
        :name="$challenge->name"
        :challenge="$challenge"
        :description="$description"
        :hasDescription="$hasDescription"
        :posterImageUrl="$posterImageUrl"
        :badgePuzzles="$puzzleTotal"
        :orderLabel="$orderLabel"
        :mediaImages="$heroMedia"
        :awardsMedal="$awardsMedal"
    >
        @if($closed)
            <x-ui.badge tone="brand">Coming soon</x-ui.badge>
        @endif
    </x-challenge.hero>

    {{-- 2. Stats trio (white) --------------------------------------------- --}}
    <x-challenge.section eyebrow="At a glance" :bg="'white'">
        <x-challenge.stat-trio
            :puzzleTotal="$puzzleTotal"
            :orderLabel="$orderLabel"
            :timeLimit="$timeLimit"
            :priceMyr="$challenge->price_myr"
            :priceUsd="$challenge->price_usd"
            :awardsMedal="$awardsMedal"
        />
    </x-challenge.section>

    {{-- 3. Journey narrative (mist) — only when there is more than the hero description --}}
    @if($contentHtml !== '')
        <x-challenge.section
            id="journey"
            eyebrow="The journey"
            heading="What this challenge is about"
            :sub="$awardsMedal ? 'Step-by-step: each puzzle is a checkpoint on your way to the medal.' : 'Step-by-step: each puzzle is a checkpoint on your way to the sticker.'"
            :bg="'mist'"
            :contained="false"
        >
            <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
                <article class="space-y-6 text-base leading-relaxed text-neutral-700">
                    {!! $contentHtml !!}
                </article>
            </div>
        </x-challenge.section>
    @endif

    {{-- 4. Media gallery + Videos (white) --------------------------------- --}}
    @if($imageGallery !== [] || $videos !== [])
        <x-challenge.section
            id="gallery"
            eyebrow="Inside the challenge"
            heading="A look at the puzzles"
            :bg="'white'"
        >
            <x-challenge.media-grid :images="$imageGallery" :alt="$challenge->name" />

            @if($videos !== [])
                <div class="@if($imageGallery !== []) mt-10 @endif">
                    <x-challenge.video-grid :videos="$videos" />
                </div>
            @endif
        </x-challenge.section>
    @endif

    {{-- 5. Medal showcase (BLACK — the visual centerpiece) ---------------- --}}
    @if($awardsMedal && ($medalArtworkUrl || $medalImages !== []))
        <x-challenge.section
            id="medal"
            eyebrow="The prize"
            heading="The finisher's medal"
            sub="A physical medal, designed for this challenge and shipped to you when you finish."
            :bg="'dark'"
        >
            <x-challenge.medal-showcase
                :name="$challenge->name"
                :medalArtworkUrl="$medalArtworkUrl"
                :medalImages="$medalImages"
            />
        </x-challenge.section>
    @endif

    {{-- 6. Benefit grid (mist) -------------------------------------------- --}}
    <x-challenge.section
        id="benefits"
        eyebrow="Plus all this"
        heading="Everything you get"
        :bg="'mist'"
    >
        <x-challenge.benefit-grid />
    </x-challenge.section>

    {{-- 7. How this challenge works — 4-step breakdown (white) ----------- --}}
    <x-challenge.section
        id="how-it-works"
        eyebrow="How it works"
        :heading="$awardsMedal ? 'Four steps. One medal.' : 'Three steps. One sticker.'"
        :sub="$awardsMedal ? 'From enrolling in '.($challenge->name ?? 'this challenge').' to holding your finished medal — here is the journey.' : 'From enrolling in '.($challenge->name ?? 'this challenge').' to unlocking your digital sticker — here is the journey.'"
        :bg="'white'"
    >
        <x-challenge.how-it-works
            :name="$challenge->name"
            :puzzleTotal="$puzzleTotal"
            :orderLabel="$orderLabel"
            :timeLimit="$timeLimit"
            :levelData="$levelData"
            :stickerArtworkUrl="$stickerArtworkUrl"
            :medalArtworkUrl="$medalArtworkUrl"
            :posterImageUrl="$posterImageUrl"
            :enrollHref="$awardsMedal ? '#enroll' : $stickyCtaHref"
            :awardsMedal="$awardsMedal"
            :ctaLabel="$awardsMedal ? 'Enroll now' : $stickyCtaLabel"
            :comingSoon="$closed"
        />
    </x-challenge.section>

    {{-- 8. Pricing / enrollment (CHARTREUSE — the brand moment) ---------- --}}
    <x-challenge.section
        id="enroll"
        eyebrow="Enroll"
        :heading="$userEnrollment ? 'Your enrollment' : ($closed ? 'Not open yet' : 'Join this challenge')"
        :sub="$awardsMedal ? 'One-time payment. We ship the medal when you finish.' : 'Free to play. No payment needed. Solve every puzzle and earn your digital sticker.'"
        :bg="'brand'"
    >
        <x-challenge.pricing-card
            :enrollUrl="$enrollUrl"
            :registerUrl="$registerUrl"
            :loginUrl="$loginUrl"
            :checkoutUrl="$checkoutUrl"
            :playUrl="$playUrl"
            :trackUrl="$trackUrl"
            :challengesUrl="$challengesUrl"
            :stickerArtworkUrl="$stickerArtworkUrl"
            :userEnrollment="$userEnrollment"
            :isGuest="$isGuest"
            :isAdmin="$isAdmin"
            :priceMyr="$challenge->price_myr"
            :priceUsd="$challenge->price_usd"
            :awardsMedal="$medalDue"
            :comingSoon="$closed"
            :freeChallenge="$freeChallenge"
            variant="brand"
        />
    </x-challenge.section>

    {{-- 9. FAQ accordion (mist) ------------------------------------------ --}}
    @if(true)
        <x-challenge.section
            id="faq"
            eyebrow="FAQ"
            heading="Frequently asked questions"
            :bg="'mist'"
        >
            <x-challenge.faq-accordion :items="$faqList" />
        </x-challenge.section>
    @endif

    {{-- 10. Terms & Conditions (white) ----------------------------------- --}}
    @if($hasTerms)
        <x-challenge.section
            id="terms"
            eyebrow="Fine print"
            heading="Terms & conditions"
            :bg="'white'"
        >
            <details class="group overflow-hidden rounded-2xl bg-white ring-1 ring-neutral-900/10 shadow-warm">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-6 py-5 text-sm font-semibold text-neutral-700">
                    <span>Tap to read the full terms for this challenge</span>
                    <svg class="h-5 w-5 shrink-0 text-neutral-500 transition-transform duration-200 group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </summary>
                <div class="border-t border-neutral-100 px-6 py-6">
                    <article class="prose prose-neutral max-w-none text-base leading-relaxed">
                        {!! $termsHtml !!}
                    </article>
                </div>
            </details>
        </x-challenge.section>
    @endif

    {{-- Sticky CTA appears after scrolling past the hero ------------------ --}}
    <x-challenge.sticky-cta
        :ctaLabel="$stickyCtaLabel"
        :ctaHref="$stickyCtaHref"
        :secondaryLabel="$stickySecondaryLabel"
        :secondaryHref="$stickySecondaryHref"
        :title="$stickyTitle"
        :subtitle="$stickySubtitle"
        :showAfter="500"
        :priceMyr="$status === null ? $challenge->price_myr : null"
        :priceUsd="$status === null ? $challenge->price_usd : null"
    >
        @if($closed)
            <x-ui.badge>Coming soon</x-ui.badge>
        @endif
    </x-challenge.sticky-cta>
</div>
