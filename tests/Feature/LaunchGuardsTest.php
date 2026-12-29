<?php

namespace Tests\Feature;

use App\Filament\Resources\Bundles\Pages\CreateBundle;
use App\Filament\Resources\Challenges\Pages\CreateChallenge;
use App\Filament\Resources\Challenges\Pages\EditChallenge;
use App\Filament\Resources\Challenges\Pages\ListChallenges;
use App\Livewire\ChallengeShow;
use App\Livewire\Dashboard;
use App\Livewire\EnrolledChallenge;
use App\Livewire\MedalRequest;
use App\Livewire\PuzzlePlayer;
use App\Models\Bundle;
use App\Models\Challenge;
use App\Models\Enrollment;
use App\Models\Fulfillment;
use App\Models\Order;
use App\Models\Puzzle;
use App\Models\Sticker;
use App\Models\User;
use App\Support\NavigationMode;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LaunchGuardsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_publishing_a_free_challenge_has_to_be_confirmed_on_create(): void
    {
        $form = Livewire::actingAs($this->admin())->test(CreateChallenge::class)
            ->fillForm(['name' => 'Gift', 'slug' => 'gift', 'price_usd' => 0, 'price_myr' => 0, 'status' => 'published'])
            ->assertSee('Free: anyone with an account can play it')
            ->assertFormFieldIsVisible('confirm_free')
            ->call('create')
            ->assertHasFormErrors(['confirm_free' => 'accepted']);

        // Ticking clears that error; publishing still needs puzzles.
        $form->fillForm(['confirm_free' => true])->call('create')
            ->assertHasNoFormErrors(['confirm_free'])
            ->assertHasFormErrors(['status']);

        // A draft needs neither.
        $form->fillForm(['status' => 'draft', 'confirm_free' => false])
            ->assertFormFieldIsHidden('confirm_free')
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame('draft', Challenge::sole()->status);
    }

    public function test_publishing_a_free_challenge_has_to_be_confirmed_on_edit(): void
    {
        $challenge = $this->challenge(['status' => 'draft', 'price_usd' => 0, 'price_myr' => 0]);

        Livewire::actingAs($this->admin())->test(EditChallenge::class, ['record' => $challenge->getRouteKey()])
            ->fillForm(['status' => 'published'])
            ->call('save')
            ->assertHasFormErrors(['confirm_free' => 'accepted'])
            ->fillForm(['confirm_free' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('published', $challenge->fresh()->status);

        // Already published and free: the box starts ticked.
        Livewire::test(EditChallenge::class, ['record' => $challenge->getRouteKey()])
            ->assertFormSet(['confirm_free' => true])
            ->call('save')
            ->assertHasNoFormErrors();
    }

    public function test_one_zero_price_warns_and_negative_prices_are_refused(): void
    {
        $challenge = $this->challenge(['price_usd' => 9.99, 'price_myr' => 39.90]);
        $warning = 'Only one price is 0';

        Livewire::actingAs($this->admin())->test(EditChallenge::class, ['record' => $challenge->getRouteKey()])
            ->assertDontSee($warning)
            ->fillForm(['price_usd' => 0])
            ->assertSee($warning)
            ->assertDontSee('Free: anyone with an account')
            ->fillForm(['price_usd' => -1, 'price_myr' => -1])
            ->call('save')
            ->assertHasFormErrors(['price_usd', 'price_myr']);

        Livewire::test(CreateBundle::class)
            ->fillForm(['name' => 'B', 'slug' => 'b', 'price_usd' => -1, 'price_myr' => -1])
            ->call('create')
            ->assertHasFormErrors(['price_usd', 'price_myr']);

        foreach ([[-1, -1], [-1, 0], [0, -5]] as [$myr, $usd]) {
            $this->assertFalse((new Challenge(['price_myr' => $myr, 'price_usd' => $usd]))->isFree());
        }
    }

    public function test_the_challenge_list_marks_free_challenges(): void
    {
        $free = $this->challenge(['price_usd' => 0, 'price_myr' => 0]);
        $paid = $this->challenge(['price_usd' => 9.99, 'price_myr' => 39.90]);

        Livewire::actingAs($this->admin())->test(ListChallenges::class)
            ->assertTableColumnFormattedStateSet('price_usd', 'Free', $free)
            ->assertTableColumnFormattedStateSet('price_myr', 'Free', $free)
            ->assertTableColumnFormattedStateNotSet('price_usd', 'Free', $paid);
    }

    public function test_an_empty_challenge_cannot_be_published(): void
    {
        $challenge = Challenge::factory()->create(['status' => 'draft']);

        $form = Livewire::actingAs($this->admin())->test(EditChallenge::class, ['record' => $challenge->getRouteKey()])
            ->fillForm(['status' => 'published'])
            ->call('save')
            ->assertHasFormErrors(['status']);

        $challenge->puzzles()->attach(Puzzle::factory()->create(), ['sequence' => 1]);

        $form->call('save')->assertHasNoFormErrors();
    }

    public function test_an_empty_challenge_takes_no_enrollment_and_makes_no_order(): void
    {
        $bundle = Bundle::factory()->create();

        foreach ([0, 9.99] as $price) {
            $challenge = Challenge::factory()->create(['price_usd' => $price, 'price_myr' => $price]);
            $bundle->challenges()->syncWithoutDetaching([$challenge->id => ['sort_order' => 1]]);

            foreach ([User::factory()->create(), $this->admin()] as $user) {
                foreach ([route('challenges.enroll', $challenge), route('bundles.enroll', $bundle)] as $url) {
                    $this->actingAs($user)->get($url)
                        ->assertRedirect(route('challenges.index'))
                        ->assertSessionHas('status');
                }
            }
        }

        $this->assertSame([0, 0], [Order::count(), Enrollment::count()]);
    }

    public function test_an_empty_challenge_is_never_complete(): void
    {
        $user = User::factory()->create();
        $enrollment = $this->enroll($user, Challenge::factory()->create());
        $message = 'This challenge has no puzzles yet. Please check back soon.';

        $this->actingAs($user)->get(route('play', $enrollment))
            ->assertRedirect(route('enrollments.show', $enrollment))
            ->assertSessionHas('status', $message);

        $this->assertSame('active', $enrollment->fresh()->status);
        $this->assertSame([0, 0], [Sticker::count(), Fulfillment::count()]);
        Livewire::actingAs($user)->test(EnrolledChallenge::class, ['enrollment' => $enrollment])
            ->assertDontSee('Solve all 0')
            ->assertDontSee('Continue playing');
    }

    public function test_an_unpaid_failed_or_refunded_order_cannot_play_or_request_a_medal(): void
    {
        foreach (['pending', 'failed', 'refunded'] as $status) {
            foreach (['active', 'completed'] as $progress) {
                $user = User::factory()->create();
                $enrollment = $this->enroll($user, $this->challenge(), $status, ['status' => $progress]);

                foreach (['play', 'medal-request'] as $route) {
                    if ($route === 'medal-request' && $progress === 'active') {
                        continue;
                    }

                    $this->actingAs($user)->get(route($route, $enrollment))
                        ->assertRedirect(route('enrollments.show', $enrollment))
                        ->assertSessionHas('status', $enrollment->lockedReason());
                }

                Livewire::actingAs($user)->test(EnrolledChallenge::class, ['enrollment' => $enrollment])
                    ->assertSee($status === 'pending' ? 'Awaiting payment' : $enrollment->lockedReason())
                    ->assertDontSee('Claim your medal')
                    ->assertDontSee('Continue playing');

                Livewire::actingAs($user)->test(Dashboard::class)
                    ->assertDontSee('Claim your physical medal')
                    ->assertDontSee('Continue playing')
                    ->assertSee(match ($status) {
                        'pending' => 'Awaiting payment',
                        'failed' => 'Payment failed',
                        'refunded' => 'Refunded',
                    });
            }
        }
    }

    public function test_a_refund_stops_an_open_play_page(): void
    {
        $user = User::factory()->create();
        $enrollment = $this->enroll($user, $challenge = $this->challenge(), 'paid');
        $page = Livewire::actingAs($user)->test(PuzzlePlayer::class, ['enrollment' => $enrollment]);

        $enrollment->orderItem->order->update(['status' => 'refunded']);

        $page->call('solvePuzzle', $challenge->puzzles()->value('puzzles.id'))->assertForbidden();
        $this->assertSame(0, $enrollment->puzzleProgress()->count());
    }

    public function test_paid_orders_and_enrollments_without_an_order_stay_playable(): void
    {
        foreach (['paid', null] as $status) {
            $user = User::factory()->create();
            $enrollment = $this->enroll($user, $this->challenge(), $status);

            $this->actingAs($user)->get(route('play', $enrollment))->assertOk();
        }
    }

    public function test_only_a_paid_order_earns_the_medal_and_a_shipped_one_stays_visible(): void
    {
        $free = ['price_usd' => 0, 'price_myr' => 0];

        foreach (['paid' => true, 'refunded' => false, 'failed' => false, 'pending' => false] as $status => $earns) {
            $enrollment = $this->enroll(User::factory()->create(), $this->challenge($free), $status, ['status' => 'completed'], 9.99);
            $this->assertSame($earns, $enrollment->earnsMedal(), $status);
        }

        $user = User::factory()->create();
        $enrollment = $this->enroll($user, $this->challenge(), 'refunded', ['status' => 'completed']);
        Fulfillment::create(['enrollment_id' => $enrollment->id, 'status' => 'shipped', 'tracking_number' => 'TRACK-1']);

        Livewire::actingAs($user)->test(EnrolledChallenge::class, ['enrollment' => $enrollment->fresh()])
            ->assertSet('derivedStatus', 'shipped')
            ->assertSee('TRACK-1');
        Livewire::actingAs($user)->test(Dashboard::class)->assertSee('Shipped')->assertDontSee('Refunded');
    }

    public function test_a_priced_challenge_without_a_fulfillment_is_not_called_free(): void
    {
        $user = User::factory()->create();
        $enrollment = $this->enroll($user, $this->challenge(), null, ['status' => 'completed']);
        $this->assertFalse($enrollment->earnsMedal());

        Livewire::actingAs($user)->test(EnrolledChallenge::class, ['enrollment' => $enrollment])
            ->assertSee('There is no medal request for this enrollment.')
            ->assertDontSee('free challenge');

        Livewire::actingAs($user)->test(MedalRequest::class, ['enrollment' => $enrollment]);
        $this->assertSame('There is no medal request for this enrollment.', session('status'));
    }

    public function test_the_free_faq_filter_matches_whole_words_only(): void
    {
        $challenge = $this->challenge(['price_usd' => 0, 'price_myr' => 0, 'faq' => [
            ['question' => 'Is this a championship?', 'answer' => 'No.'],
            ['question' => 'When is the medal shipped?', 'answer' => 'Never.'],
        ]]);

        $this->get(route('challenges.show', $challenge))
            ->assertSee('Is this a championship?')
            ->assertDontSee('When is the medal shipped?');
    }

    public function test_the_challenge_page_names_the_real_puzzle_order_and_offers_no_replay(): void
    {
        foreach (NavigationMode::cases() as $mode) {
            $challenge = $this->challenge(['puzzle_navigation_mode' => $mode->value, 'rules' => ['order' => 'sequential']]);

            Livewire::test(ChallengeShow::class, ['challenge' => $challenge])
                ->assertSee($mode === NavigationMode::Free ? 'Any order' : 'Solve in order')
                ->assertDontSee('replay puzzles');
        }
    }

    private function admin(): User
    {
        $this->seed(RolesSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        return $admin;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function challenge(array $attributes = []): Challenge
    {
        $challenge = Challenge::factory()->create($attributes);
        $challenge->puzzles()->attach(Puzzle::factory()->create(), ['sequence' => 1]);

        return $challenge;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function enroll(User $user, Challenge $challenge, ?string $orderStatus = null, array $attributes = [], float $amount = 0): Enrollment
    {
        $item = null;

        if ($orderStatus !== null) {
            $order = Order::factory()->create(['user_id' => $user->id, 'status' => $orderStatus]);
            $amount = $amount ?: (float) $challenge->price_usd;
            $item = $order->items()->create([
                'item_type' => 'challenge', 'item_id' => $challenge->id, 'name_snapshot' => $challenge->name,
                'unit_price' => $amount, 'quantity' => 1, 'line_total' => $amount,
            ]);
        }

        return Enrollment::create($attributes + [
            'user_id' => $user->id, 'challenge_id' => $challenge->id,
            'order_item_id' => $item?->id, 'status' => 'active',
        ]);
    }
}
