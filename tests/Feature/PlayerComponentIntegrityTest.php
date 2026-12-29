<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Widgets\UserActivityTimeline;
use App\Filament\Resources\Users\Widgets\UsersOverview;
use App\Filament\Widgets\AdminKpiOverview;
use App\Livewire\ChallengeShow;
use App\Livewire\Dashboard;
use App\Livewire\EnrolledChallenge;
use App\Livewire\MedalRequest;
use App\Livewire\PuzzlePlayer;
use App\Models\Challenge;
use App\Models\Enrollment;
use App\Models\Fulfillment;
use App\Models\Order;
use App\Models\Puzzle;
use App\Models\Review;
use App\Models\User;
use App\Services\CommerceHierarchyService;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class PlayerComponentIntegrityTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_the_medal_request_cannot_be_tampered_with(): void
    {
        [$user, $enrollment] = $this->completed();

        foreach (['alreadyRequested' => false, 'enrollment' => null, 'fulfillment' => null, 'challenge' => null] as $property => $value) {
            $this->assertLocked($this->medalForm($user, $enrollment), $property, $value);
        }
    }

    public function test_a_stale_medal_form_cannot_pull_a_shipped_medal_back(): void
    {
        [$user, $enrollment] = $this->completed();

        foreach (['ready_to_ship', 'shipped', 'delivered'] as $status) {
            Fulfillment::sole()->update(['status' => 'pending']);
            $form = $this->medalForm($user, $enrollment);
            // Staff moves it on while the form is still open.
            Fulfillment::sole()->update(['status' => $status]);

            $form->call('requestMedal')->assertSet('alreadyRequested', true)->assertNotDispatched('medal-requested');

            $this->assertSame($status, Fulfillment::sole()->status);
            $this->assertNull(Fulfillment::sole()->address_snapshot);
            $this->assertNull($user->fresh()->city);
        }
    }

    public function test_a_pending_medal_request_moves_to_ready_to_ship(): void
    {
        [$user, $enrollment] = $this->completed();

        $this->medalForm($user, $enrollment)->call('requestMedal')->assertDispatched('medal-requested');

        $this->assertSame('ready_to_ship', Fulfillment::sole()->status);
    }

    public function test_player_pages_check_the_owner_on_every_request(): void
    {
        [$user, $enrollment] = $this->completed();
        $intruder = User::factory()->create();

        $pages = [
            fn () => $this->medalForm($user, $enrollment),
            fn () => Livewire::actingAs($user)->test(EnrolledChallenge::class, ['enrollment' => $enrollment]),
        ];

        foreach ($pages as $page) {
            $component = $page();
            $this->actingAs($intruder);
            $component->call('$refresh')->assertForbidden();

            $component = $page();
            auth()->logout();
            $component->call('$refresh')->assertForbidden();
        }

        $this->assertSame('pending', Fulfillment::sole()->status);
    }

    public function test_status_and_challenge_pages_lock_what_the_server_decides(): void
    {
        [$user, $enrollment] = $this->completed();

        foreach (['enrollment', 'challenge', 'fulfillment', 'review', 'sticker', 'derivedStatus', 'completedPuzzles', 'solvedPuzzleIds'] as $property) {
            $this->assertLocked(Livewire::actingAs($user)->test(EnrolledChallenge::class, ['enrollment' => $enrollment]), $property, null);
        }

        foreach (['challenge', 'userEnrollment', 'contentHtml'] as $property) {
            $this->assertLocked(Livewire::actingAs($user)->test(ChallengeShow::class, ['challenge' => $enrollment->challenge]), $property, null);
        }
    }

    public function test_a_review_is_submitted_once(): void
    {
        [$user, $enrollment] = $this->completed();
        Review::factory()->pending()->create(['enrollment_id' => $enrollment->id, 'challenge_id' => $enrollment->challenge_id, 'user_id' => $user->id]);

        $first = Livewire::actingAs($user)->test(EnrolledChallenge::class, ['enrollment' => $enrollment]);
        $second = Livewire::actingAs($user)->test(EnrolledChallenge::class, ['enrollment' => $enrollment]);
        $first->set('puzzleRating', 5)->set('platformRating', 5)->call('submitReview');
        $second->set('puzzleRating', 1)->set('platformRating', 1)->call('submitReview')->assertForbidden();

        $this->assertSame(5, Review::sole()->puzzle_rating);
    }

    public function test_a_later_price_change_neither_adds_nor_removes_a_medal(): void
    {
        [$freeUser, $free] = $this->finish(['price_usd' => 0, 'price_myr' => 0]);
        [, $paid] = $this->finish(['price_usd' => 9.99, 'price_myr' => 39.90]);

        $free->challenge->update(['price_usd' => 9.99, 'price_myr' => 39.90]);
        $paid->challenge->update(['price_usd' => 0, 'price_myr' => 0]);

        foreach ([$free, $paid] as $enrollment) {
            app(CommerceHierarchyService::class)->syncFulfillmentForEnrollment($enrollment->fresh());
        }

        $this->assertFalse($free->fresh()->earnsMedal());
        $this->assertTrue($paid->fresh()->earnsMedal());
        $this->assertSame([$paid->id], Fulfillment::pluck('enrollment_id')->all());

        Livewire::actingAs($freeUser)->test(EnrolledChallenge::class, ['enrollment' => $free->fresh()])
            ->assertDontSee('Claim your medal')
            ->assertSee('Sticker earned');
        Livewire::actingAs($freeUser)->test(Dashboard::class)->assertSee('Sticker earned');
        Livewire::actingAs($freeUser)->test(ChallengeShow::class, ['challenge' => $free->challenge->fresh()])
            ->assertDontSee('medal shipment');
    }

    public function test_an_active_enrollment_follows_the_price_at_completion(): void
    {
        [, $becameFree] = $this->finish(['price_usd' => 9.99, 'price_myr' => 39.90], ['price_usd' => 0, 'price_myr' => 0]);
        [, $becamePaid] = $this->finish(['price_usd' => 0, 'price_myr' => 0], ['price_usd' => 9.99, 'price_myr' => 39.90]);

        $this->assertFalse($becameFree->earnsMedal());
        $this->assertTrue($becamePaid->earnsMedal());
    }

    public function test_completion_by_staff_records_the_medal(): void
    {
        $user = User::factory()->create();
        $edited = Enrollment::create(['user_id' => $user->id, 'challenge_id' => Challenge::factory()->create()->id, 'status' => 'active']);
        $edited->update(['status' => 'completed']);
        app(CommerceHierarchyService::class)->syncFulfillmentForEnrollment($edited);

        $created = Enrollment::create(['user_id' => $user->id, 'challenge_id' => Challenge::factory()->create()->id, 'status' => 'completed']);
        app(CommerceHierarchyService::class)->syncFulfillmentForEnrollment($created);

        $this->assertSame(['ready_to_ship', 'ready_to_ship'], Fulfillment::pluck('status')->all());
    }

    public function test_the_page_is_told_about_a_puzzle_only_while_there_is_one(): void
    {
        $user = User::factory()->create();
        $challenge = Challenge::factory()->create();
        $puzzles = Puzzle::factory()->count(2)->create();
        $challenge->puzzles()->attach($puzzles->mapWithKeys(fn (Puzzle $puzzle, int $i) => [$puzzle->id => ['sequence' => $i + 1]])->all());
        $enrollment = Enrollment::create(['user_id' => $user->id, 'challenge_id' => $challenge->id, 'status' => 'active']);

        Livewire::actingAs($user)->test(PuzzlePlayer::class, ['enrollment' => $enrollment])
            ->call('solvePuzzle', $puzzles[0]->id)
            ->assertDispatched('puzzle-loaded')
            ->call('solvePuzzle', $puzzles[1]->id)
            ->assertSet('isComplete', true)
            ->assertNotDispatched('puzzle-loaded');

        Livewire::actingAs($user)->test(PuzzlePlayer::class, ['enrollment' => $enrollment->fresh()])
            ->assertNotDispatched('puzzle-loaded');
    }

    public function test_free_orders_are_not_counted_as_paying(): void
    {
        $this->seed(RolesSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $freeloader = User::factory()->create();
        Order::factory()->paid()->create(['user_id' => $freeloader->id, 'subtotal_amount' => 0, 'total_amount' => 0]);
        $payer = User::factory()->create();
        Order::factory()->paid()->create(['user_id' => $payer->id]);

        $this->assertSame([0, 1], [$freeloader->paidOrdersCount(), $payer->paidOrdersCount()]);
        $this->assertSame([$payer->id], User::whereHas('orders', fn ($query) => $query->paidWithMoney())->pluck('id')->all());

        $this->assertSame('1', $this->stat(AdminKpiOverview::class, 'Paid Orders'));
        $this->assertSame('1', $this->stat(UsersOverview::class, 'Paying Users'));

        Livewire::actingAs($admin)->test(UserActivityTimeline::class, ['record' => $freeloader])
            ->assertSee('Started a free challenge')
            ->assertDontSee('Payment received');
    }

    private function stat(string $widget, string $label): string
    {
        $stats = (new \ReflectionMethod($widget, 'getStats'))->invoke(new $widget);

        foreach ($stats as $stat) {
            if (str_starts_with((string) $stat->getLabel(), $label)) {
                return (string) $stat->getValue();
            }
        }

        $this->fail("No stat labelled {$label}");
    }

    private function assertLocked(Testable $component, string $property, mixed $value): void
    {
        try {
            $component->set($property, $value);
            $this->fail("{$property} is not locked");
        } catch (CannotUpdateLockedPropertyException) {
            $this->addToAssertionCount(1);
        }
    }

    private function medalForm(User $user, Enrollment $enrollment): Testable
    {
        return Livewire::actingAs($user)->test(MedalRequest::class, ['enrollment' => $enrollment->fresh()])
            ->set('addressLine1', '1 Road')->set('city', 'KL')->set('state', 'KL')->set('postcode', '50000')->set('country', 'Malaysia');
    }

    /**
     * A completed enrollment with a pending fulfillment.
     *
     * @return array{0: User, 1: Enrollment}
     */
    private function completed(): array
    {
        $user = User::factory()->create(['city' => null]);
        $enrollment = Enrollment::create([
            'user_id' => $user->id, 'challenge_id' => Challenge::factory()->create()->id, 'status' => 'completed', 'completed_at' => now(),
        ]);
        Fulfillment::create(['enrollment_id' => $enrollment->id, 'status' => 'pending']);

        return [$user, $enrollment];
    }

    /**
     * Plays a one-puzzle challenge to the end, optionally repricing it first.
     *
     * @param  array<string, float|int>  $prices
     * @param  array<string, float|int>  $newPrices
     * @return array{0: User, 1: Enrollment}
     */
    private function finish(array $prices, array $newPrices = []): array
    {
        $user = User::factory()->create();
        $challenge = Challenge::factory()->create($prices);
        $puzzle = Puzzle::factory()->create();
        $challenge->puzzles()->attach($puzzle, ['sequence' => 1]);
        $enrollment = Enrollment::create(['user_id' => $user->id, 'challenge_id' => $challenge->id, 'status' => 'active']);
        $challenge->update($newPrices);

        Livewire::actingAs($user)->test(PuzzlePlayer::class, ['enrollment' => $enrollment->fresh()])
            ->call('solvePuzzle', $puzzle->id);

        return [$user, $enrollment->fresh()];
    }
}
