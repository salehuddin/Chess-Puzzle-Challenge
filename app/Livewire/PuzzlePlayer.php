<?php

namespace App\Livewire;

use App\Models\Challenge;
use App\Models\Enrollment;
use App\Models\Fulfillment;
use App\Models\Puzzle;
use App\Models\PuzzleProgress;
use App\Models\Review;
use App\Models\Sticker;
use App\Support\NavigationMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;

class PuzzlePlayer extends Component
{
    #[Locked]
    public Enrollment $enrollment;

    // Only the model's key reaches the browser; its puzzles are loaded per request.
    #[Locked]
    public Challenge $challenge;

    #[Locked]
    public ?string $currentFen = null;

    #[Locked]
    public ?array $currentMoves = null;

    #[Locked]
    public ?int $currentPuzzleId = null;

    /**
     * @var array<int, string>
     */
    #[Locked]
    public ?array $currentPuzzleThemes = null;

    #[Locked]
    public int $totalPuzzles = 0;

    #[Locked]
    public int $completedPuzzles = 0;

    #[Locked]
    public int $solvedWithHelpCount = 0;

    #[Locked]
    public int $skippedCount = 0;

    #[Locked]
    public ?NavigationMode $navigationMode = null;

    #[Locked]
    public ?int $skipTokensTotal = null;

    #[Locked]
    public ?int $skipTokensRemaining = null;

    /**
     * Wrong moves after which the solution may be shown.
     */
    #[Locked]
    public int $revealAfter = 3;

    #[Locked]
    public bool $earnsMedal = false;

    /**
     * True when the player has finished all unsolved puzzles, but some
     * skipped-but-unsolved puzzles remain (strict_skip endgame).
     */
    #[Locked]
    public bool $needsCleanup = false;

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
     * @var array<int, int>
     */
    #[Locked]
    public array $skippedUnsolvedPuzzleIds = [];

    /**
     * @var array<int, int>
     */
    #[Locked]
    public array $solvedWithHelpPuzzleIds = [];

    /**
     * Chronological solve history for the "More info" panel.
     *
     * Each entry: ['sequence' => int, 'solved_at' => CarbonInterface|null]
     * Ordered oldest → newest so the latest solve appears at the bottom.
     *
     * @var array<int, array{sequence: int, solved_at: Carbon|null}>
     */
    #[Locked]
    public array $challengeProgress = [];

    public bool $showHistory = false;

    #[Locked]
    public bool $isComplete = false;

    #[Locked]
    public bool $isFinalPuzzle = false;

    #[Locked]
    public bool $medalRequestPending = false;

    #[Locked]
    public bool $reviewPending = false;

    public ?int $puzzleRating = null;

    public ?int $platformRating = null;

    public ?string $reviewTitle = null;

    public ?string $reviewBody = null;

    public function mount(Enrollment $enrollment): void
    {
        $this->enrollment = $enrollment;
        $this->guardPlayer();

        if ($reason = $enrollment->lockedReason()) {
            $this->sendToStatusPage($reason);

            return;
        }

        $this->challenge = $enrollment->challenge;
        $this->navigationMode = $this->challenge->puzzle_navigation_mode;
        $this->skipTokensTotal = $this->challenge->effectiveSkipTokenCount();
        $this->revealAfter = $this->challenge->effectiveAutosolveThreshold();

        $this->loadCurrentPuzzle();
    }

    /**
     * Runs on every request after the first, before any action or property
     * update, because the player may have logged out or switched accounts.
     */
    public function hydrate(): void
    {
        $this->guardPlayer();

        // The order may have been refunded since the page was opened.
        abort_if($this->enrollment->lockedReason() !== null, 403);
    }

    /**
     * Toggle the "More info" disclosure on the challenge info card.
     */
    public function toggleHistory(): void
    {
        $this->showHistory = ! $this->showHistory;
    }

    /**
     * In Free mode the player can jump to any unsolved puzzle from the grid.
     */
    public function selectPuzzle(int $id): void
    {
        if (! $this->challenge->puzzle_navigation_mode->allowsFreeOrder()) {
            return;
        }

        if (! $this->findPuzzle($id) || in_array($id, $this->progress()['solved'], true)) {
            return;
        }

        $this->loadCurrentPuzzle(selectedId: $id);
    }

    public function solvePuzzle(int $id): void
    {
        $this->solve($id, withHelp: false);
    }

    public function solveWithHelp(int $id): void
    {
        $this->solve($id, withHelp: true);
    }

    /**
     * Skip the next puzzle — only valid in strict_skip mode.
     * Counts as "passed" so the player can advance, but the puzzle remains
     * unsolved and must be revisited before challenge completion.
     */
    public function skipPuzzle(int $id): void
    {
        if (! $this->challenge->puzzle_navigation_mode->allowsSkip()) {
            return;
        }

        $denied = DB::transaction(function () use ($id): bool {
            $this->lockEnrollment();

            // A stale tab may ask to skip a puzzle that has already been passed.
            if ($this->nextPuzzle($this->progress())?->id !== $id) {
                return false;
            }

            if ($this->enrollment->skipsRemaining() <= 0) {
                return true;
            }

            $this->ensureProgressRow($id);
            $this->progressQuery($id)
                ->whereNull('solved_at')
                ->whereNull('skipped_at')
                ->update(['skipped_at' => now()]);

            return false;
        });

        if ($denied) {
            $this->dispatch('skip-denied', message: 'No skip tokens remaining for this challenge.');

            return;
        }

        $this->loadCurrentPuzzle();
    }

    /**
     * Server-side wrong-move counter.
     */
    #[Renderless]
    public function recordAttempt(int $id): void
    {
        $this->countOnUnsolved($id, 'attempts');
    }

    #[Renderless]
    public function recordHint(int $id): void
    {
        $this->countOnUnsolved($id, 'hints_used');
    }

    /**
     * Submit the player review for this challenge.
     *
     * Validates the two chess-piece ratings and optional free-form feedback,
     * then flips the pending Review record into the submitted state.
     */
    public function submitReview(): void
    {
        $validated = $this->validate([
            'puzzleRating' => ['required', 'integer', 'between:1,5'],
            'platformRating' => ['required', 'integer', 'between:1,5'],
            'reviewTitle' => ['nullable', 'string', 'max:120'],
            'reviewBody' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($validated): void {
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
        });

        $this->reviewPending = false;
        $this->reset(['puzzleRating', 'platformRating', 'reviewTitle', 'reviewBody']);

        $this->dispatch('review-submitted');
    }

    /**
     * The signed-in player must own an active or completed enrollment.
     */
    private function guardPlayer(): void
    {
        abort_unless(
            auth()->id() !== null
                && auth()->id() === $this->enrollment->user_id
                && in_array($this->enrollment->status, ['active', 'completed'], true),
            403,
        );
    }

    private function sendToStatusPage(string $message): void
    {
        session()->flash('status', $message);

        $this->redirect(route('enrollments.show', $this->enrollment));
    }

    /**
     * Records a solve if the puzzle belongs to this challenge and the
     * navigation mode allows it. Repeating a solve changes nothing.
     */
    private function solve(int $puzzleId, bool $withHelp): void
    {
        if (! $this->findPuzzle($puzzleId)) {
            // Every puzzle was detached while the page was open.
            if ($this->challengePuzzles()->isEmpty()) {
                $this->loadCurrentPuzzle();
            }

            return;
        }

        $allowed = DB::transaction(function () use ($puzzleId, $withHelp): bool {
            $this->lockEnrollment();

            if (! $this->maySolve($puzzleId)) {
                return false;
            }

            $this->ensureProgressRow($puzzleId);
            $this->progressQuery($puzzleId)
                ->whereNull('solved_at')
                ->update(['solved_at' => now(), 'solved_with_help' => $withHelp]);

            return true;
        });

        if ($allowed) {
            $this->loadCurrentPuzzle(afterId: $puzzleId);
        }
    }

    /**
     * Ordered modes allow puzzles already passed or skipped, plus the next one.
     * Read from the database, so a stale second tab is judged correctly.
     */
    private function maySolve(int $puzzleId): bool
    {
        $mode = $this->challenge->puzzle_navigation_mode;

        if ($mode->allowsFreeOrder()) {
            return true;
        }

        $progress = $this->progress();

        return in_array($puzzleId, $progress['solved'], true)
            || ($mode->allowsSkip() && in_array($puzzleId, $progress['skipped'], true))
            || $this->nextPuzzle($progress)?->id === $puzzleId;
    }

    /**
     * Loads the puzzle to show: the selected one, else (in free mode) the next
     * unsolved one after $afterId, else the first one not yet passed.
     */
    private function loadCurrentPuzzle(?int $selectedId = null, ?int $afterId = null): void
    {
        // A challenge without puzzles is neither playable nor complete.
        if ($this->challengePuzzles()->isEmpty()) {
            $this->sendToStatusPage('This challenge has no puzzles yet. Please check back soon.');

            return;
        }

        $progress = $this->progress();

        $this->orderedPuzzleIds = $this->challengePuzzles()->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
        $this->solvedPuzzleIds = $progress['solved'];
        $this->solvedWithHelpPuzzleIds = $progress['withHelp'];
        $this->skippedUnsolvedPuzzleIds = $progress['skipped'];

        $this->totalPuzzles = count($this->orderedPuzzleIds);
        $this->completedPuzzles = count($progress['solved']);
        $this->solvedWithHelpCount = count($progress['withHelp']);
        $this->skippedCount = count($progress['skipped']);
        $this->skipTokensRemaining = $this->enrollment->skipsRemaining();

        $this->isComplete = false;
        $this->needsCleanup = false;
        $this->isFinalPuzzle = false;

        $next = $selectedId !== null ? $this->findPuzzle($selectedId) : null;
        $next ??= $this->nextPuzzle($progress, $afterId);

        // Only skipped puzzles are left: strict_skip players must revisit them.
        if (! $next && $this->challenge->puzzle_navigation_mode->allowsSkip()) {
            $next = $this->challengePuzzles()->first(fn (Puzzle $puzzle) => in_array($puzzle->id, $progress['skipped'], true));
            $this->needsCleanup = $next !== null;
        }

        if ($next) {
            $this->loadPuzzleState($next);
            $this->isFinalPuzzle = $this->totalPuzzles - $this->completedPuzzles === 1;
            $this->dispatch('puzzle-loaded');
        } else {
            $this->isComplete = true;
            $this->currentFen = null;
            $this->currentMoves = null;
            $this->currentPuzzleId = null;
            $this->currentPuzzleThemes = null;

            $this->finalizeIfEligible();
            $this->medalRequestPending = $this->resolveMedalRequestPending();
            $this->reviewPending = $this->resolveReviewPending();
        }

        $this->earnsMedal = $this->enrollment->earnsMedal();

        // Build a puzzle_id → 1-based sequence map (matches the grid order).
        $sequenceMap = collect($this->orderedPuzzleIds)
            ->mapWithKeys(fn ($id, $index) => [$id => $index + 1]);

        $this->challengeProgress = $progress['history']
            ->map(fn (PuzzleProgress $record) => [
                'sequence' => $sequenceMap->get((int) $record->puzzle_id, 0),
                'solved_at' => $record->solved_at,
            ])
            ->values()
            ->all();
    }

    /**
     * The first puzzle not yet passed. In free mode, the search starts after
     * $afterId and wraps round.
     *
     * @param  array{solved: array<int, int>, skipped: array<int, int>}  $progress
     */
    private function nextPuzzle(array $progress, ?int $afterId = null): ?Puzzle
    {
        $mode = $this->challenge->puzzle_navigation_mode;
        $puzzles = $this->challengePuzzles();
        $passed = $mode->allowsSkip()
            ? array_merge($progress['solved'], $progress['skipped'])
            : $progress['solved'];

        if ($afterId !== null && $mode->allowsFreeOrder()) {
            $position = $puzzles->search(fn (Puzzle $puzzle) => $puzzle->id === $afterId);

            if ($position !== false) {
                $puzzles = $puzzles->slice($position + 1)->concat($puzzles->take($position + 1));
            }
        }

        return $puzzles->first(fn (Puzzle $puzzle) => ! in_array($puzzle->id, $passed, true));
    }

    /**
     * @return Collection<int, Puzzle>
     */
    private function challengePuzzles(): Collection
    {
        return $this->challenge->puzzles;
    }

    private function findPuzzle(int $puzzleId): ?Puzzle
    {
        return $this->challengePuzzles()->firstWhere('id', $puzzleId);
    }

    /**
     * This player's progress on the puzzles currently in the challenge.
     *
     * @return array{solved: array<int, int>, withHelp: array<int, int>, skipped: array<int, int>, history: Collection<int, PuzzleProgress>}
     */
    private function progress(): array
    {
        $rows = PuzzleProgress::query()
            ->where('user_id', $this->enrollment->user_id)
            ->where('challenge_id', $this->enrollment->challenge_id)
            ->whereIn('puzzle_id', $this->challengePuzzles()->pluck('id')->all())
            ->get(['puzzle_id', 'solved_at', 'solved_with_help', 'skipped_at']);

        $solved = $rows->whereNotNull('solved_at');
        $ids = fn (Collection $records): array => $records->pluck('puzzle_id')->map(fn ($id) => (int) $id)->values()->all();

        return [
            'solved' => $ids($solved),
            'withHelp' => $ids($solved->where('solved_with_help', true)),
            'skipped' => $ids($rows->whereNull('solved_at')->whereNotNull('skipped_at')),
            'history' => $solved->sortBy('solved_at'),
        ];
    }

    /**
     * Serialises solves and skips of one enrollment across parallel requests.
     * Must be called inside a transaction.
     */
    private function lockEnrollment(): Enrollment
    {
        return Enrollment::query()->lockForUpdate()->findOrFail($this->enrollment->id);
    }

    /**
     * Safe against another request creating the same row: the unique index on
     * (user_id, challenge_id, puzzle_id) makes the second insert a no-op.
     */
    private function ensureProgressRow(int $puzzleId): void
    {
        PuzzleProgress::query()->insertOrIgnore([
            'user_id' => $this->enrollment->user_id,
            'challenge_id' => $this->enrollment->challenge_id,
            'puzzle_id' => $puzzleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @return Builder<PuzzleProgress>
     */
    private function progressQuery(int $puzzleId): Builder
    {
        return PuzzleProgress::query()
            ->where('user_id', $this->enrollment->user_id)
            ->where('challenge_id', $this->enrollment->challenge_id)
            ->where('puzzle_id', $puzzleId);
    }

    private function countOnUnsolved(int $puzzleId, string $column): void
    {
        if (! $this->findPuzzle($puzzleId)) {
            return;
        }

        $this->ensureProgressRow($puzzleId);
        $this->progressQuery($puzzleId)->whereNull('solved_at')->increment($column);
    }

    private function loadPuzzleState(Puzzle $puzzle): void
    {
        $this->currentPuzzleId = $puzzle->id;
        $this->currentFen = $puzzle->fen;
        $this->currentMoves = $puzzle->moves;
        $this->currentPuzzleThemes = is_array($puzzle->themes) ? array_values(array_map('strval', $puzzle->themes)) : [];
    }

    private function finalizeIfEligible(): void
    {
        if ($this->totalPuzzles === 0 || $this->completedPuzzles !== $this->totalPuzzles) {
            return;
        }

        DB::transaction(function () {
            $enrollment = $this->lockEnrollment();

            if ($enrollment->status !== 'active') {
                $this->enrollment = $enrollment;

                return;
            }

            $enrollment->status = 'completed';
            $enrollment->completed_at = now();
            $enrollment->save();

            Sticker::firstOrCreate([
                'user_id' => $enrollment->user_id,
                'challenge_id' => $enrollment->challenge_id,
            ], [
                'unlocked_at' => now(),
            ]);

            Review::firstOrCreate([
                'enrollment_id' => $enrollment->id,
            ], [
                'challenge_id' => $enrollment->challenge_id,
                'user_id' => $enrollment->user_id,
                'status' => 'pending',
            ]);

            $this->enrollment = $enrollment->fresh();
        });
    }

    private function resolveMedalRequestPending(): bool
    {
        $fulfillment = Fulfillment::where('enrollment_id', $this->enrollment->id)->first();

        return $fulfillment?->status === 'pending';
    }

    private function resolveReviewPending(): bool
    {
        return Review::where('enrollment_id', $this->enrollment->id)
            ->where('status', 'pending')
            ->exists();
    }

    #[Layout('layouts.play')]
    public function render()
    {
        return view('livewire.puzzle-player');
    }
}
