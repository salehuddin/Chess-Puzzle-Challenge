<?php

namespace Tests\Feature;

use App\Filament\Resources\Challenges\Pages\CreateChallenge;
use App\Livewire\PuzzlePlayer;
use App\Models\Challenge;
use App\Models\Enrollment;
use App\Models\Fulfillment;
use App\Models\Puzzle;
use App\Models\PuzzleProgress;
use App\Models\Review;
use App\Models\Sticker;
use App\Models\User;
use App\Notifications\ChallengeCompletedNotification;
use App\Support\NavigationMode;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class PuzzlePlayerSolveRulesTest extends TestCase
{
    use LazilyRefreshDatabase;

    private User $user;

    private Challenge $challenge;

    /** @var array<int, Puzzle> */
    private array $puzzles;

    private Enrollment $enrollment;

    public function test_a_half_finished_puzzle_in_free_mode_is_not_lost_after_choosing_another(): void
    {
        $this->setUpPlayer(NavigationMode::Free);

        $this->play()
            ->call('selectPuzzle', $this->id(2))
            // The solve of the puzzle left half finished arrives afterwards.
            ->call('solvePuzzle', $this->id(0));

        $this->assertSame([$this->id(0)], $this->solvedIds());
    }

    public function test_free_mode_moves_on_to_the_next_unsolved_puzzle_and_wraps_round(): void
    {
        $this->setUpPlayer(NavigationMode::Free, 4);

        $this->play()
            ->call('selectPuzzle', $this->id(2))
            ->call('solvePuzzle', $this->id(2))
            ->assertSet('currentPuzzleId', $this->id(3))
            ->call('solvePuzzle', $this->id(3))
            ->assertSet('currentPuzzleId', $this->id(0));
    }

    public function test_a_stale_second_tab_does_not_lose_or_change_a_solve(): void
    {
        $this->setUpPlayer(NavigationMode::Strict);

        $first = $this->play();
        $stale = $this->play();

        $first->call('solvePuzzle', $this->id(0))->call('solvePuzzle', $this->id(1));
        $solvedAt = $this->progressFor(0)->solved_at;

        $this->travel(1)->hours();

        // The stale tab still shows puzzle 1: repeating it changes nothing.
        $stale->call('solveWithHelp', $this->id(0))
            ->assertSet('currentPuzzleId', $this->id(2))
            ->assertSet('completedPuzzles', 2);

        $this->assertFalse($this->progressFor(0)->solved_with_help);
        $this->assertTrue($solvedAt->equalTo($this->progressFor(0)->solved_at));
        $this->assertSame(2, PuzzleProgress::count());
    }

    public function test_a_puzzle_from_another_challenge_is_refused_in_every_action(): void
    {
        $this->setUpPlayer(NavigationMode::Free);
        $other = Puzzle::factory()->create();
        Challenge::factory()->create()->puzzles()->attach($other, ['sequence' => 1]);

        $this->play()
            ->call('selectPuzzle', $other->id)
            ->assertSet('currentPuzzleId', $this->id(0))
            ->call('solvePuzzle', $other->id)
            ->call('solveWithHelp', $other->id)
            ->call('recordAttempt', $other->id)
            ->call('recordHint', $other->id);

        $this->assertSame(0, PuzzleProgress::count());
    }

    public function test_every_request_checks_who_is_signed_in(): void
    {
        $this->setUpPlayer(NavigationMode::StrictSkip);
        $intruder = User::factory()->create();

        $calls = [
            fn (Testable $component) => $component->call('solvePuzzle', $this->id(0)),
            fn (Testable $component) => $component->call('solveWithHelp', $this->id(0)),
            fn (Testable $component) => $component->call('skipPuzzle', $this->id(0)),
            fn (Testable $component) => $component->call('recordAttempt', $this->id(0)),
            fn (Testable $component) => $component->call('recordHint', $this->id(0)),
            fn (Testable $component) => $component->call('toggleHistory'),
            fn (Testable $component) => $component->set('reviewTitle', 'Hello'),
        ];

        foreach ($calls as $call) {
            // Logged out in another tab.
            $component = $this->play();
            auth()->logout();
            $call($component)->assertForbidden();

            // Switched account in another tab.
            $component = $this->play();
            $this->actingAs($intruder);
            $call($component)->assertForbidden();
        }

        $this->assertSame(0, PuzzleProgress::count());
    }

    public function test_an_enrollment_that_is_no_longer_active_is_refused(): void
    {
        $this->setUpPlayer(NavigationMode::Strict);
        $component = $this->play();
        // The column only allows active and completed, so the status is changed on
        // the model the component re-reads.
        Enrollment::retrieved(fn (Enrollment $enrollment) => $enrollment->status = 'cancelled');

        $component->call('solvePuzzle', $this->id(0))->assertForbidden();

        $this->assertSame(0, PuzzleProgress::count());
    }

    public function test_the_browser_cannot_set_locked_properties(): void
    {
        $this->setUpPlayer(NavigationMode::Strict);

        $properties = [
            'enrollment' => null, 'challenge' => null, 'currentFen' => 'x', 'currentMoves' => [],
            'currentPuzzleId' => 1, 'currentPuzzleThemes' => [], 'isFinalPuzzle' => true,
            'completedPuzzles' => 3, 'totalPuzzles' => 1, 'needsCleanup' => true, 'navigationMode' => 'free',
            'skipTokensTotal' => 99, 'skipTokensRemaining' => 99, 'revealAfter' => 0, 'earnsMedal' => true,
            'isComplete' => true, 'medalRequestPending' => true, 'reviewPending' => true,
            'orderedPuzzleIds' => [], 'solvedPuzzleIds' => [1], 'skippedUnsolvedPuzzleIds' => [1],
            'solvedWithHelpPuzzleIds' => [1], 'solvedWithHelpCount' => 1, 'skippedCount' => 1,
            'challengeProgress' => [],
        ];

        foreach ($properties as $property => $value) {
            try {
                $this->play()->set($property, $value);
                $this->fail("{$property} is not locked");
            } catch (CannotUpdateLockedPropertyException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->play()->set('showHistory', true)->assertSet('showHistory', true);
    }

    public function test_the_last_solve_completes_the_challenge_exactly_once(): void
    {
        Notification::fake();
        $this->setUpPlayer(NavigationMode::Strict, 1);

        $first = $this->play();
        $second = $this->play();

        $first->call('solvePuzzle', $this->id(0))->assertSet('isComplete', true);
        $completedAt = $this->enrollment->fresh()->completed_at;
        $this->travel(1)->hours();
        $second->call('solvePuzzle', $this->id(0))->assertSet('isComplete', true);

        $this->assertTrue($completedAt->equalTo($this->enrollment->fresh()->completed_at));
        $this->assertSame([1, 1, 1], [Sticker::count(), Fulfillment::count(), Review::count()]);
        Notification::assertSentToTimes($this->user, ChallengeCompletedNotification::class, 1);
    }

    public function test_strict_modes_refuse_a_puzzle_out_of_order(): void
    {
        foreach ([NavigationMode::Strict, NavigationMode::StrictAutosolve, NavigationMode::StrictSkip] as $mode) {
            $this->setUpPlayer($mode);

            $this->play()
                ->call('solvePuzzle', $this->id(1))
                ->call('solveWithHelp', $this->id(2))
                ->call('skipPuzzle', $this->id(1))
                ->assertSet('currentPuzzleId', $this->id(0));

            $this->assertSame([], $this->solvedIds(), $mode->value);
        }
    }

    public function test_a_skipped_puzzle_may_be_solved_later(): void
    {
        $this->setUpPlayer(NavigationMode::StrictSkip);

        $this->play()
            ->call('skipPuzzle', $this->id(0))
            ->call('solvePuzzle', $this->id(0))
            ->assertSet('currentPuzzleId', $this->id(1))
            ->assertSet('skipTokensRemaining', 3);
    }

    public function test_two_tabs_cannot_overspend_skip_tokens(): void
    {
        $this->setUpPlayer(NavigationMode::StrictSkip, 3, ['skip_token_count' => 1]);

        $first = $this->play();
        $second = $this->play();

        $first->call('skipPuzzle', $this->id(0));
        // The same puzzle again is a harmless repeat; the next one has no token.
        $second->call('skipPuzzle', $this->id(0))->assertNotDispatched('skip-denied')
            ->call('skipPuzzle', $this->id(1))->assertDispatched('skip-denied');

        $this->assertSame(1, $this->enrollment->skipsUsed());
    }

    public function test_the_solution_can_be_shown_in_every_mode(): void
    {
        foreach (NavigationMode::cases() as $mode) {
            $this->setUpPlayer($mode);

            $this->play()->assertSet('revealAfter', 3)->call('solveWithHelp', $this->id(0));

            $this->assertTrue($this->progressFor(0)->solved_with_help, $mode->value);
        }

        $this->setUpPlayer(NavigationMode::Strict, 3, ['autosolve_threshold' => 6]);
        $this->play()->assertSet('revealAfter', 6);
    }

    public function test_attempts_and_hints_count_without_rendering_and_stop_once_solved(): void
    {
        $this->setUpPlayer(NavigationMode::Strict);
        $component = $this->play();

        $component->call('recordAttempt', $this->id(0));
        $this->assertArrayNotHasKey('html', $component->effects);
        $component->call('recordHint', $this->id(0));
        $this->assertArrayNotHasKey('html', $component->effects);

        $component->call('solvePuzzle', $this->id(0))
            ->call('recordAttempt', $this->id(0))
            ->call('recordHint', $this->id(0));

        $progress = $this->progressFor(0);
        $this->assertSame([1, 1], [$progress->attempts, $progress->hints_used]);
    }

    public function test_only_the_current_puzzle_is_sent_to_the_browser(): void
    {
        $this->setUpPlayer(NavigationMode::Strict);
        $this->puzzles[2]->update(['fen' => '8/8/8/4k3/8/3QK3/8/8 w - - 7 99', 'moves' => ['h7h6', 'a2a1']]);

        $html = $this->play()->call('toggleHistory')->html();

        $this->assertStringNotContainsString('h7h6', $html);
        $this->assertStringNotContainsString('7 99', $html);
    }

    public function test_the_reveal_threshold_field_shows_in_every_navigation_mode(): void
    {
        $this->seed(RolesSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $form = Livewire::actingAs($admin)->test(CreateChallenge::class);

        foreach (NavigationMode::cases() as $mode) {
            $form->fillForm(['puzzle_navigation_mode' => $mode->value])
                ->assertFormFieldIsVisible('autosolve_threshold');

            $mode === NavigationMode::StrictSkip
                ? $form->assertFormFieldIsVisible('skip_token_count')
                : $form->assertFormFieldIsHidden('skip_token_count');
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function setUpPlayer(NavigationMode $mode, int $puzzles = 3, array $attributes = []): void
    {
        $this->user = User::factory()->create();
        $this->challenge = Challenge::factory()->create(['puzzle_navigation_mode' => $mode->value] + $attributes);

        $created = Puzzle::factory()->count($puzzles)->create();
        $this->challenge->puzzles()->attach($created->mapWithKeys(fn (Puzzle $puzzle, int $i) => [$puzzle->id => ['sequence' => $i + 1]])->all());
        $this->puzzles = $created->all();

        PuzzleProgress::query()->delete();
        $this->enrollment = Enrollment::create([
            'user_id' => $this->user->id,
            'challenge_id' => $this->challenge->id,
            'status' => 'active',
            'activated_at' => now(),
        ]);
    }

    private function play(): Testable
    {
        return Livewire::actingAs($this->user)->test(PuzzlePlayer::class, ['enrollment' => $this->enrollment->fresh()]);
    }

    private function id(int $index): int
    {
        return $this->puzzles[$index]->id;
    }

    private function progressFor(int $index): PuzzleProgress
    {
        return PuzzleProgress::where('puzzle_id', $this->id($index))->where('user_id', $this->user->id)->sole();
    }

    /**
     * @return array<int, int>
     */
    private function solvedIds(): array
    {
        return PuzzleProgress::where('user_id', $this->user->id)->whereNotNull('solved_at')->orderBy('puzzle_id')->pluck('puzzle_id')->all();
    }
}
