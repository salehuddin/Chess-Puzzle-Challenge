<?php

namespace Tests\Feature;

use App\Livewire\ChallengeIndex;
use App\Livewire\ChallengeShow;
use App\Livewire\Dashboard;
use App\Models\Bundle;
use App\Models\Challenge;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\Puzzle;
use App\Models\Setting;
use App\Models\User;
use App\Services\Settings;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

class ComingSoonTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const NOT_OPEN = "This challenge isn't open yet.";

    public function test_the_contract(): void
    {
        $paid = $this->challenge();
        $free = $this->challenge(0);
        $bundle = Bundle::factory()->create();
        $freeBundle = Bundle::factory()->create(['price_myr' => 0, 'price_usd' => 0]);

        $this->payments(false);
        $this->assertFalse(Settings::paymentsOpen());
        $this->assertTrue($paid->isComingSoon());
        $this->assertFalse($free->isComingSoon());
        $this->assertTrue($bundle->isComingSoon());
        // A 0 bundle still needs an order to be paid, so it is closed too.
        $this->assertTrue($freeBundle->isComingSoon());

        $this->payments(true);
        $this->assertTrue(Settings::paymentsOpen());
        $this->assertFalse($paid->isComingSoon());
        $this->assertFalse($bundle->isComingSoon());

        $this->app['env'] = 'production';
        $this->assertFalse(Settings::paymentsOpen());
        $this->app['env'] = 'testing';
    }

    public function test_closed_payments_give_a_guest_no_sign_up_and_no_enroll_button(): void
    {
        $this->payments(false);
        $challenge = $this->challenge();

        $this->get(route('challenges.enroll', $challenge))
            ->assertRedirect(route('challenges.show', $challenge))
            ->assertSessionHas('status', self::NOT_OPEN);

        $this->get(route('challenges.show', $challenge))->assertOk()
            ->assertSee('Coming soon')
            ->assertSee('Try a puzzle')
            ->assertSee('Can I join this challenge now?')
            ->assertSee('RM 79.90')
            ->assertDontSee('Enroll now')
            ->assertDontSee(route('challenges.enroll', $challenge, absolute: false), false)
            ->assertDontSee(urlencode('/challenges/'.$challenge->slug.'/enroll'), false);

        $this->assertSame(0, Order::count());
    }

    public function test_a_free_challenge_is_offered_only_when_one_is_available(): void
    {
        $this->payments(false);
        $challenge = $this->challenge();
        $this->challenge(0, ['status' => 'draft']);

        Livewire::test(ChallengeShow::class, ['challenge' => $challenge])
            ->assertSee('Try a puzzle')->assertDontSee('Try a free challenge');

        $free = $this->challenge(0);

        Livewire::test(ChallengeShow::class, ['challenge' => $challenge])
            ->assertSee('Try a free challenge')
            ->assertSee(route('challenges.show', $free), false)
            ->assertDontSee('Try a puzzle');
    }

    public function test_closed_payments_give_a_player_no_order(): void
    {
        $this->payments(false);
        $player = User::factory()->create();
        $challenge = $this->challenge();

        $this->actingAs($player)->get(route('challenges.enroll', $challenge))
            ->assertRedirect(route('challenges.show', $challenge))
            ->assertSessionHas('status', self::NOT_OPEN);

        Livewire::actingAs($player)->test(ChallengeShow::class, ['challenge' => $challenge])
            ->assertSee('Coming soon')
            ->assertDontSee('Enroll now')
            ->assertDontSee(route('challenges.enroll', $challenge, absolute: false), false);

        Livewire::actingAs($player)->test(ChallengeIndex::class)->assertSee('Coming soon');

        Livewire::actingAs($player)->test(Dashboard::class)
            ->assertSee('Coming soon')->assertSee('Try a puzzle');

        $this->assertSame([0, 0], [Order::count(), Enrollment::count()]);
    }

    public function test_closed_payments_block_bundles_for_guests_and_players(): void
    {
        $this->payments(false);
        $bundle = $this->bundle();
        $zero = $this->bundle(0);
        $target = route('challenges.index');

        foreach ([$bundle, $zero] as $each) {
            $this->get(route('bundles.enroll', $each))->assertRedirect($target)->assertSessionHas('status', self::NOT_OPEN);
        }

        $this->get(route('challenges.index'))
            ->assertSee('Coming soon')->assertDontSee('Buy bundle')
            ->assertDontSee(route('bundles.enroll', $bundle), false);

        $this->actingAs(User::factory()->create());

        foreach ([$bundle, $zero] as $each) {
            $this->get(route('bundles.enroll', $each))->assertRedirect($target);
        }

        $this->assertSame(0, Order::count());
    }

    public function test_staff_keep_the_buttons_and_can_still_enroll_while_payments_are_closed(): void
    {
        $this->payments(false);
        $this->seed(RolesSeeder::class);
        $challenge = $this->challenge();
        $bundle = $this->bundle();

        foreach (['super_admin', 'editor', 'fulfillment'] as $role) {
            $staff = User::factory()->create();
            $staff->assignRole($role);

            Livewire::actingAs($staff)->test(ChallengeShow::class, ['challenge' => $challenge])
                ->assertSee(route('challenges.enroll', $challenge, absolute: false), false)
                ->assertDontSee('Coming soon');
            Livewire::actingAs($staff)->test(ChallengeIndex::class)
                ->assertSee('Buy bundle')->assertDontSee('Coming soon');

            $this->actingAs($staff)->get(route('challenges.enroll', $challenge));
            $this->actingAs($staff)->get(route('bundles.enroll', $bundle));

            $this->assertSame(2, $staff->orders()->count(), $role);
        }
    }

    public function test_open_payments_work_as_before(): void
    {
        $this->payments(true);
        $challenge = $this->challenge();
        $bundle = $this->bundle();

        $enroll = route('challenges.enroll', $challenge, absolute: false);
        $this->get($enroll)->assertRedirect(route('register', ['redirect_to' => $enroll]));
        $buy = route('bundles.enroll', $bundle, absolute: false);
        $this->get($buy)->assertRedirect(route('register', ['redirect_to' => $buy]));

        $this->get(route('challenges.show', $challenge))
            ->assertSee('Get started')->assertDontSee('Coming soon');
        $this->get(route('challenges.index'))
            ->assertSee('Buy bundle')->assertDontSee('Coming soon');

        $player = User::factory()->create();
        $this->actingAs($player)->get($enroll)->assertRedirect(route('checkout.show', Order::sole()));
    }

    public function test_free_challenges_are_unaffected(): void
    {
        $this->payments(false);
        $free = $this->challenge(0);

        $enroll = route('challenges.enroll', $free, absolute: false);
        $this->get($enroll)->assertRedirect(route('register', ['redirect_to' => $enroll]));
        $this->get(route('challenges.show', $free))->assertDontSee('Coming soon')->assertSee('Get started');

        $player = User::factory()->create();
        $this->actingAs($player)->get($enroll)->assertRedirect(route('play', Enrollment::sole()));
    }

    public function test_an_existing_unpaid_order_and_enrollment_are_left_as_they_were(): void
    {
        $this->payments(true);
        $player = User::factory()->create();
        $challenge = $this->challenge();
        $this->actingAs($player)->get(route('challenges.enroll', $challenge));
        $order = Order::sole();

        $this->payments(false);

        $this->actingAs($player)->get(route('checkout.show', $order))->assertOk()
            ->assertSee("payment isn't open yet. Your order is saved.", false);
        Livewire::actingAs($player)->test(Dashboard::class)->call('setTab', 'orders')
            ->assertSee('View order')->assertSee("Online payment isn't open yet.", false);
        $this->actingAs($player)->get(route('challenges.enroll', $challenge))
            ->assertRedirect(route('challenges.show', $challenge));
        $this->assertSame(['pending', 1], [$order->fresh()->status, Order::count()]);

        $enrollment = Enrollment::create([
            'user_id' => $player->id, 'challenge_id' => $challenge->id,
            'order_item_id' => $order->items->sole()->id, 'status' => 'active',
        ]);

        $this->actingAs($player)->get(route('challenges.enroll', $challenge))
            ->assertRedirect(route('play', $enrollment));
        Livewire::actingAs($player)->test(ChallengeShow::class, ['challenge' => $challenge])
            ->assertSee('Complete payment')->assertDontSee('Coming soon');
        Livewire::actingAs($player)->test(ChallengeIndex::class)
            ->assertSee('Payment Pending')->assertDontSee('Coming soon');
    }

    public function test_the_free_challenge_offered_is_one_the_player_has_not_started(): void
    {
        $this->payments(false);
        $paid = $this->challenge();
        $started = $this->challenge(0);
        $player = User::factory()->create();
        $this->actingAs($player)->get(route('challenges.enroll', $started));

        Livewire::actingAs($player)->test(ChallengeShow::class, ['challenge' => $paid])
            ->assertSee('Try a puzzle')->assertDontSee('Try a free challenge');

        $next = $this->challenge(0);

        Livewire::actingAs($player)->test(ChallengeShow::class, ['challenge' => $paid])
            ->assertSee(route('challenges.show', $next), false)
            ->assertDontSee(route('challenges.show', $started), false);
    }

    public function test_signing_up_or_logging_in_with_a_return_address_makes_no_order_and_no_loop(): void
    {
        $this->payments(false);
        $challenge = $this->challenge();
        $enroll = route('challenges.enroll', $challenge, absolute: false);
        $existing = User::factory()->create();

        $this->post(route('register'), [
            'name' => 'New Player', 'email' => 'new@example.test',
            'password' => 'password-1234', 'password_confirmation' => 'password-1234',
            'redirect_to' => $enroll,
        ])->assertRedirect($enroll);
        $this->get($enroll)->assertRedirect(route('challenges.show', $challenge));
        $this->get(route('challenges.show', $challenge))->assertOk();

        $this->post(route('logout'));
        $this->post(route('login'), ['email' => $existing->email, 'password' => 'password', 'redirect_to' => $enroll])
            ->assertRedirect($enroll);
        $this->get($enroll)->assertRedirect(route('challenges.show', $challenge));
        $this->get(route('challenges.show', $challenge))->assertOk()->assertSee('Coming soon');

        $this->assertSame([0, 0], [Order::count(), Enrollment::count()]);
    }

    public function test_a_completed_enrollment_is_unaffected_while_payments_are_closed(): void
    {
        $this->payments(false);
        $challenge = $this->challenge();
        $player = User::factory()->create();
        $enrollment = Enrollment::create([
            'user_id' => $player->id, 'challenge_id' => $challenge->id, 'status' => 'completed', 'completed_at' => now(),
        ]);
        $order = Order::factory()->create(['user_id' => $player->id, 'status' => 'paid']);
        $item = $order->items()->create([
            'item_type' => 'challenge', 'item_id' => $challenge->id, 'name_snapshot' => $challenge->name,
            'unit_price' => 19.99, 'quantity' => 1, 'line_total' => 19.99,
        ]);
        $enrollment->update(['order_item_id' => $item->id]);

        $this->actingAs($player)->get(route('challenges.enroll', $challenge))
            ->assertRedirect(route('enrollments.show', $enrollment));
        Livewire::actingAs($player)->test(ChallengeShow::class, ['challenge' => $challenge])
            ->assertSee('View details')->assertDontSee('Coming soon');
        $this->assertSame(1, Order::count());
    }

    /**
     * The settings are remembered for one request or one job only, so the
     * long-running queue worker sees a change made by another process.
     */
    public function test_a_queue_job_reads_the_settings_afresh(): void
    {
        config(['queue.default' => 'database']);
        $this->payments(true);
        $this->assertTrue(Settings::paymentsOpen());

        dispatch(function (): void {
            cache()->put('open-in-first-job', Settings::paymentsOpen());

            // Another process closes payments, without touching this memory.
            Setting::where('key', 'payments')->first()->update(['value' => ['sandbox_mode' => false]]);
            Cache::store()->forget(Settings::CACHE_KEY);
        });
        dispatch(fn () => cache()->put('open-in-second-job', Settings::paymentsOpen()));

        // The whole suite runs in this process, well over the worker's 128 MB default.
        $this->artisan('queue:work', ['--stop-when-empty' => true, '--memory' => 1024])->assertSuccessful();

        $this->assertTrue(cache('open-in-first-job'));
        $this->assertFalse(cache('open-in-second-job'));
    }

    private function payments(bool $open): void
    {
        Settings::set('payments', ['sandbox_mode' => $open]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function challenge(float $price = 79.9, array $attributes = []): Challenge
    {
        $challenge = Challenge::factory()->create($attributes + ['price_myr' => $price, 'price_usd' => $price ? 19.99 : 0]);
        $challenge->puzzles()->attach(Puzzle::factory()->create(), ['sequence' => 1]);

        return $challenge;
    }

    private function bundle(float $price = 139.9): Bundle
    {
        $bundle = Bundle::factory()->create(['price_myr' => $price, 'price_usd' => $price ? 34.99 : 0]);
        $bundle->challenges()->attach($this->challenge(), ['sort_order' => 1]);

        return $bundle;
    }
}
