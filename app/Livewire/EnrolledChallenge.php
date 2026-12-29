<?php

namespace App\Livewire;

use App\Models\Enrollment;
use App\Models\PuzzleProgress;
use App\Models\Review;
use App\Services\Settings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

class EnrolledChallenge extends Component
{
    #[Locked]
    public Enrollment $enrollment;

    #[Locked]
    public $challenge;

    #[Locked]
    public $fulfillment;

    #[Locked]
    public $review;

    #[Locked]
    public $sticker;

    #[Locked]
    public string $derivedStatus;

    #[Locked]
    public int $totalPuzzles = 0;

    #[Locked]
    public int $completedPuzzles = 0;

    /**
     * @var array<int, int>
     */
    #[Locked]
    public array $orderedPuzzleIds = [];

    /**
     * @var array<int, int>
     */
    #[Locked]
    public array $solvedPuzzleIds = [];

    /**
     * Chronological solve history.
     *
     * @var array<int, array{sequence: int, solved_at: Carbon|null}>
     */
    #[Locked]
    public array $challengeProgress = [];

    // Inline review form state
    public ?int $puzzleRating = null;

    public ?int $platformRating = null;

    public ?string $reviewTitle = null;

    public ?string $reviewBody = null;

    public function mount(Enrollment $enrollment)
    {
        if (auth()->id() !== $enrollment->user_id) {
            abort(403);
        }

        $this->enrollment = $enrollment;

        $this->enrollment->load([
            'challenge.puzzles',
            'fulfillment',
            'review',
            'sticker',
            'orderItem.order:id,user_id,status,total_amount,created_at',
        ]);

        $this->challenge = $this->enrollment->challenge;
        $this->fulfillment = $this->enrollment->fulfillment;
        $this->review = $this->enrollment->review;
        $this->sticker = $this->enrollment->sticker;

        $this->derivedStatus = $this->enrollment->derivedStatus();

        $this->totalPuzzles = $this->challenge->puzzles->count();

        $this->loadProgress();

        if ($this->review && $this->review->status === 'pending') {
            $this->puzzleRating = $this->review->puzzle_rating;
            $this->platformRating = $this->review->platform_rating;
            $this->reviewTitle = $this->review->title;
            $this->reviewBody = $this->review->body;
        }
    }

    /**
     * Checked on every request: the player may have switched accounts.
     */
    public function hydrate(): void
    {
        abort_unless(auth()->id() === $this->enrollment->user_id, 403);
    }

    protected function loadProgress(): void
    {
        $challengePuzzles = $this->challenge->puzzles;

        $solvedPuzzleIds = PuzzleProgress::where('user_id', auth()->id())
            ->where('challenge_id', $this->enrollment->challenge_id)
            ->whereNotNull('solved_at')
            ->pluck('puzzle_id')
            ->toArray();

        $this->completedPuzzles = count($solvedPuzzleIds);

        $this->orderedPuzzleIds = $challengePuzzles
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        $this->solvedPuzzleIds = array_map('intval', $solvedPuzzleIds);

        $sequenceMap = collect($this->orderedPuzzleIds)
            ->mapWithKeys(fn ($id, $index) => [$id => $index + 1]);

        $this->challengeProgress = PuzzleProgress::query()
            ->where('user_id', auth()->id())
            ->where('challenge_id', $this->enrollment->challenge_id)
            ->whereNotNull('solved_at')
            ->orderBy('solved_at')
            ->get(['puzzle_id', 'solved_at'])
            ->map(fn ($record) => [
                'sequence' => $sequenceMap->get((int) $record->puzzle_id, 0),
                'solved_at' => $record->solved_at,
            ])
            ->values()
            ->all();
    }

    /**
     * Submit the inline review form on this page.
     *
     * Mirrors PuzzlePlayer::submitReview() — same validation rules and
     * record transition — so admin tools see identical shape regardless
     * of which surface the player used to leave the review.
     */
    public function submitReview(): void
    {
        $validated = $this->validate([
            'puzzleRating' => ['required', 'integer', 'between:1,5'],
            'platformRating' => ['required', 'integer', 'between:1,5'],
            'reviewTitle' => ['nullable', 'string', 'max:120'],
            'reviewBody' => ['nullable', 'string', 'max:2000'],
        ]);

        $review = DB::transaction(function () use ($validated): Review {
            $review = Review::where('enrollment_id', $this->enrollment->id)->lockForUpdate()->first();

            abort_if(! $review || $review->user_id !== auth()->id(), 403);
            abort_if($review->status !== 'pending', 403);

            $review->update([
                'puzzle_rating' => $validated['puzzleRating'],
                'platform_rating' => $validated['platformRating'],
                'title' => $validated['reviewTitle'],
                'body' => $validated['reviewBody'],
                'status' => 'submitted',
                'submitted_at' => now(),
            ]);

            return $review;
        });

        $this->review = $review->fresh();
        $this->reset(['puzzleRating', 'platformRating', 'reviewTitle', 'reviewBody']);

        $this->dispatch('review-submitted');
    }

    /**
     * After submitReview dispatches 'review-submitted', Alpine re-calls this
     * to refresh the read-only display from the freshly-updated row.
     */
    public function refreshReview(): void
    {
        $this->review = $this->enrollment->review?->fresh();
    }

    #[Layout('layouts.app')]
    public function render()
    {
        return view('livewire.enrolled-challenge', [
            // The sandbox is the only payment provider so far.
            'canPay' => Settings::isPaymentSandbox(),
        ]);
    }
}
