<?php

namespace Tests\Feature;

use App\Livewire\ChallengeIndex;
use App\Livewire\ChallengeShow;
use App\Livewire\Dashboard;
use App\Livewire\EnrolledChallenge;
use App\Livewire\PuzzlePlayer;
use App\Models\Challenge;
use App\Models\Enrollment;
use App\Models\Fulfillment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Puzzle;
use App\Models\Sticker;
use App\Models\User;
use App\Services\Settings;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FreeChallengeEnrollmentTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_a_free_challenge_unlocks_whether_payments_are_open_or_not(): void
    {
        foreach (['sandbox on' => [true, false], 'sandbox off' => [false, false], 'production' => [true, true]] as $case => [$sandbox, $production]) {
            Settings::set('payments', ['sandbox_mode' => $sandbox]);
            $this->app['env'] = $production ? 'production' : 'testing';

            $user = User::factory()->create();
            $challenge = $this->challenge();

            $response = $this->actingAs($user)->get(route('challenges.enroll', $challenge));
            $enrollment = Enrollment::whereBelongsTo($user)->sole();

            $response->assertRedirect(route('play', $enrollment))->assertSessionHas('status', "You're in. Good luck!");
            $this->assertSame('active', $enrollment->status, $case);

            $order = $user->orders()->sole();
            $this->assertSame(['paid', '0.00', 'free'], [$order->status, $order->total_amount, $order->payment_provider], $case);
            $this->assertNotNull($order->paid_at);
            $this->assertSame($order->id, $enrollment->orderItem->order_id);
        }

        $this->app['env'] = 'testing';
    }

    public function test_a_challenge_that_is_not_free_never_unlocks(): void
    {
        Settings::set('payments', ['sandbox_mode' => false]);

        foreach ([[39.9, 9.99], [0, 9.99], [39.9, 0]] as [$myr, $usd]) {
            $user = User::factory()->create();
            $challenge = $this->challenge(['price_myr' => $myr, 'price_usd' => $usd]);

            $this->actingAs($user)->get(route('challenges.enroll', $challenge).'?price_usd=0&price_myr=0')
                ->assertRedirect(route('challenges.show', $challenge));

            $this->assertSame(0, Enrollment::whereBelongsTo($user)->count(), json_encode([$myr, $usd]));
            $this->assertSame(0, $user->orders()->count());
        }
    }

    /**
     * Both price columns are NOT NULL default 0, so a challenge saved without a
     * price is stored as 0/0 and is free. The admin form guards against that.
     */
    public function test_a_challenge_saved_without_a_price_is_stored_as_zero_and_is_free(): void
    {
        $challenge = Challenge::create(['name' => 'Unpriced', 'slug' => 'unpriced', 'sku' => 'UNPRICED', 'status' => 'published'])->fresh();

        $this->assertSame(['0.00', '0.00'], [$challenge->price_usd, $challenge->price_myr]);
        $this->assertTrue($challenge->isFree());
        // Only an unsaved model can have no price at all.
        $this->assertFalse((new Challenge(['price_myr' => null, 'price_usd' => null]))->isFree());
    }

    public function test_repeating_the_enrollment_gives_one_enrollment_and_one_order(): void
    {
        $user = User::factory()->create();
        $challenge = $this->challenge();

        $this->actingAs($user)->get(route('challenges.enroll', $challenge));
        $enrollment = Enrollment::sole();
        $this->actingAs($user)->get(route('challenges.enroll', $challenge))
            ->assertRedirect(route('play', $enrollment));

        $this->assertSame([1, 1, 1], [Enrollment::count(), Order::count(), OrderItem::count()]);
    }

    public function test_an_old_unpaid_zero_order_is_completed_instead_of_making_another(): void
    {
        $user = User::factory()->create();
        $challenge = $this->challenge();
        $order = $this->pendingOrder($user, $challenge, 0);

        $this->actingAs($user)->get(route('challenges.enroll', $challenge));

        $this->assertSame(1, Order::count());
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->paid_at);
        $this->assertSame($order->id, Enrollment::sole()->orderItem->order_id);
    }

    public function test_an_order_with_an_amount_is_never_marked_paid(): void
    {
        $user = User::factory()->create();
        $challenge = $this->challenge();
        $old = $this->pendingOrder($user, $challenge, 19.99);

        $this->actingAs($user)->get(route('challenges.enroll', $challenge));

        $this->assertSame('pending', $old->fresh()->status);
        $this->assertSame(2, Order::count());
    }

    public function test_a_zero_order_holding_more_than_this_challenge_is_left_alone(): void
    {
        $user = User::factory()->create();
        $challenge = $this->challenge();
        $old = $this->pendingOrder($user, $challenge, 0);
        $old->items()->create([
            'item_type' => 'challenge', 'item_id' => $this->challenge()->id,
            'name_snapshot' => 'Other', 'unit_price' => 0, 'quantity' => 1, 'line_total' => 0,
        ]);

        $this->actingAs($user)->get(route('challenges.enroll', $challenge));

        $this->assertSame('pending', $old->fresh()->status);
        $this->assertSame($challenge->id, Enrollment::sole()->challenge_id);
    }

    public function test_an_old_zero_order_is_offered_as_start_challenge_everywhere(): void
    {
        Settings::set('payments', ['sandbox_mode' => true]);
        $user = User::factory()->create();
        $challenge = $this->challenge();
        $order = $this->pendingOrder($user, $challenge, 0);
        $start = 'href="'.route('challenges.enroll', $challenge).'"';

        Livewire::actingAs($user)->test(Dashboard::class)
            ->call('setTab', 'orders')
            ->assertSee($start, false)
            ->assertSee('Start challenge')
            ->assertDontSee('Complete payment')
            ->assertDontSee('View order');

        Livewire::actingAs($user)->test(ChallengeShow::class, ['challenge' => $challenge])->assertSet('userEnrollment', null);
        Livewire::actingAs($user)->test(ChallengeIndex::class)->assertDontSee('Complete payment');

        foreach (['get' => 'checkout.show', 'post' => 'checkout.pay'] as $verb => $route) {
            $this->actingAs($user)->{$verb}(route($route, $order))->assertRedirect(route('challenges.enroll', $challenge));
        }

        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_an_enrollment_on_an_unpaid_zero_order_is_offered_as_start_and_completed(): void
    {
        $user = User::factory()->create();
        $challenge = $this->challenge();
        $order = $this->pendingOrder($user, $challenge, 0);
        $enrollment = Enrollment::create([
            'user_id' => $user->id, 'challenge_id' => $challenge->id,
            'order_item_id' => $order->items->first()->id, 'status' => 'active',
        ]);

        foreach ([
            Livewire::actingAs($user)->test(Dashboard::class)->assertSee('Ready to start'),
            Livewire::actingAs($user)->test(EnrolledChallenge::class, ['enrollment' => $enrollment]),
        ] as $page) {
            $page->assertSee('href="'.route('challenges.enroll', $challenge).'"', false)
                ->assertDontSee('Awaiting payment')
                ->assertDontSee('Complete payment')
                ->assertDontSee('View order');
        }

        $this->actingAs($user)->get(route('challenges.enroll', $challenge))->assertRedirect(route('play', $enrollment));

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame([1, 1], [Order::count(), Enrollment::count()]);
    }

    public function test_drafts_archived_and_inactive_challenges_cannot_be_enrolled_in(): void
    {
        $closed = [['status' => 'draft'], ['status' => 'archived'], ['is_active' => false]];

        foreach ($closed as $attributes) {
            foreach ([0, 19.99] as $price) {
                $challenge = $this->challenge($attributes + ['price_usd' => $price, 'price_myr' => $price]);

                $this->app['auth']->forgetGuards();
                $this->get(route('challenges.enroll', $challenge))->assertNotFound();
                $this->actingAs(User::factory()->create())->get(route('challenges.enroll', $challenge))->assertNotFound();
            }
        }

        $this->assertSame([0, 0], [Order::count(), Enrollment::count()]);
    }

    public function test_staff_can_still_enroll_in_a_draft(): void
    {
        $this->seed(RolesSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $this->actingAs($admin)->get(route('challenges.enroll', $this->challenge(['status' => 'draft'])));

        $this->assertSame(1, Enrollment::whereBelongsTo($admin)->count());
    }

    public function test_a_guest_registers_and_returns_to_the_play_screen(): void
    {
        $challenge = $this->challenge();
        $enroll = route('challenges.enroll', $challenge, absolute: false);

        $this->get($enroll)->assertRedirect(route('register', ['redirect_to' => $enroll]));

        $this->post(route('register'), [
            'name' => 'New Player',
            'email' => 'new@example.test',
            'password' => 'password-1234',
            'password_confirmation' => 'password-1234',
            'redirect_to' => $enroll,
        ])->assertRedirect($enroll);

        $this->get($enroll)->assertRedirect(route('play', Enrollment::sole()));
    }

    public function test_finishing_a_free_challenge_gives_a_sticker_and_no_fulfillment(): void
    {
        $user = User::factory()->create();
        $challenge = $this->challenge();
        $this->actingAs($user)->get(route('challenges.enroll', $challenge));

        Livewire::actingAs($user)->test(PuzzlePlayer::class, ['enrollment' => Enrollment::sole()])
            ->call('solvePuzzle', $challenge->puzzles()->value('puzzles.id'))
            ->assertSet('isComplete', true);

        $this->assertSame([1, 0], [Sticker::count(), Fulfillment::count()]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function challenge(array $attributes = []): Challenge
    {
        $challenge = Challenge::factory()->create($attributes + ['price_usd' => 0, 'price_myr' => 0]);
        $challenge->puzzles()->attach(Puzzle::factory()->create(), ['sequence' => 1]);

        return $challenge;
    }

    private function pendingOrder(User $user, Challenge $challenge, float $amount): Order
    {
        $order = Order::factory()->create([
            'user_id' => $user->id, 'subtotal_amount' => $amount, 'total_amount' => $amount,
        ]);
        $order->items()->create([
            'item_type' => 'challenge', 'item_id' => $challenge->id, 'name_snapshot' => $challenge->name,
            'unit_price' => $amount, 'quantity' => 1, 'line_total' => $amount,
        ]);

        return $order;
    }
}
