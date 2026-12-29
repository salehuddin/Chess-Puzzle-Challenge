<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\EnrolledChallenge;
use App\Livewire\HallOfFame;
use App\Livewire\PuzzlePlayer;
use App\Models\Challenge;
use App\Models\Enrollment;
use App\Models\Fulfillment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Puzzle;
use App\Models\PuzzleProgress;
use App\Models\Sticker;
use App\Models\User;
use App\Services\Settings;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Js;
use Livewire\Livewire;
use Tests\TestCase;

class PlayerDashboardTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_dashboard_has_two_accessible_tabs_and_the_old_collection_tab_falls_back(): void
    {
        $user = User::factory()->create();

        $component = Livewire::actingAs($user)->test(Dashboard::class)
            ->assertSee('role="tablist"', false)
            ->assertSee('aria-controls="panel-challenges"', false)
            ->assertSee('aria-controls="panel-orders"', false)
            ->assertDontSee('Collection')
            ->assertSee('No challenges yet')
            ->assertDontSee('physical stickers');

        $this->assertSame(2, substr_count($component->html(), 'role="tab"'));

        $component->call('setTab', 'orders')->assertSet('activeTab', 'orders')->assertSee('No orders yet')
            ->call('setTab', 'collection')->assertSet('activeTab', 'challenges')
            ->set('activeTab', 'collection')->assertSet('activeTab', 'challenges')->assertSee('No challenges yet');
    }

    public function test_each_card_shows_its_status_and_a_medal_is_claimed_from_one_place(): void
    {
        $user = User::factory()->create();

        $claim = $this->enroll($user, 'completed', 'pending');
        $this->enroll($user, 'completed', 'ready_to_ship');
        $this->enroll($user, 'completed', 'shipped', ['tracking_url' => 'https://courier.example/abc', 'courier' => 'Pos Laju']);
        $this->enroll($user, 'completed', 'delivered');
        $active = $this->enroll($user, 'active');
        $unpaid = $this->enroll($user, 'active');
        $order = $this->order($user, $unpaid, 'pending', 'MYR', 79.90);
        Settings::set('payments', ['sandbox_mode' => true]);

        $html = Livewire::actingAs($user)->test(Dashboard::class)
            ->assertSeeInOrder(['Claim your physical medal', 'In progress', 'Awaiting payment', 'Completed'])
            ->assertSee('Medal to claim')
            ->assertSee('Being prepared')
            ->assertSee('Shipped')
            ->assertSee('Delivered')
            ->assertSee('Track package (Pos Laju)')
            ->assertSee('Start challenge')
            ->assertSee('Pending payment')
            ->html();

        $this->assertSame(1, substr_count($html, 'href="'.route('medal-request', $claim).'"'));
        $this->assertSame(1, substr_count($html, 'href="'.route('play', $active).'"'));
        $this->assertSame(1, substr_count($html, 'href="'.route('checkout.show', $order->id).'"'));
    }

    public function test_most_recently_played_challenge_comes_first(): void
    {
        $user = User::factory()->create();
        $older = $this->enroll($user, 'active');
        $newer = $this->enroll($user, 'active');
        $older->forceFill(['created_at' => now()->subWeek()])->save();

        $this->travel(-1)->days();
        $this->solve($user, $newer);
        $this->travelBack();
        $this->solve($user, $older);

        Livewire::actingAs($user)->test(Dashboard::class)
            ->assertSeeInOrder([$older->challenge->name, $newer->challenge->name])
            ->assertSee('Continue playing')
            ->assertSee('1 / 1 puzzles');
    }

    public function test_orders_show_their_own_currency_without_converting(): void
    {
        $user = User::factory()->create();
        $this->order($user, $this->enroll($user, 'active'), 'paid', 'MYR', 79.90);
        $this->order($user, $this->enroll($user, 'active'), 'paid', 'USD', 19.99);

        Livewire::actingAs($user)->test(Dashboard::class)
            ->call('setTab', 'orders')
            ->assertSee('RM 79.90')
            ->assertSee('USD 19.99')
            ->assertDontSee('MYR 79.90');
    }

    public function test_hall_of_fame_counts_only_unlocked_stickers_and_lists_them_first(): void
    {
        $user = User::factory()->create();
        $locked = Challenge::factory()->create();
        $placeholder = Challenge::factory()->create();
        $earned = Challenge::factory()->create();
        $retired = Challenge::factory()->inactive()->create();
        Challenge::factory()->inactive()->create(['name' => 'Never Earned Retired']);

        Sticker::create(['user_id' => $user->id, 'challenge_id' => $earned->id, 'unlocked_at' => now()]);
        Sticker::create(['user_id' => $user->id, 'challenge_id' => $retired->id, 'unlocked_at' => now()->subDay()]);
        Sticker::create(['user_id' => $user->id, 'challenge_id' => $placeholder->id, 'unlocked_at' => null]);

        Livewire::actingAs($user)->test(HallOfFame::class)
            ->assertSee('2 of 4 collected')
            ->assertSeeInOrder([$earned->name, $retired->name, $locked->name, $placeholder->name])
            ->assertSee('Earned '.now()->format('M j, Y'))
            ->assertSee('href="'.route('challenges.show', $locked->slug).'"', false)
            ->assertDontSee('Never Earned Retired')
            ->assertDontSee('physical medals');
    }

    public function test_hall_of_fame_has_an_empty_state(): void
    {
        Livewire::actingAs(User::factory()->create())->test(HallOfFame::class)
            ->assertSee('No stickers to collect yet');
    }

    public function test_status_page_shows_the_whole_saved_address_and_offers_one_claim_action(): void
    {
        $user = User::factory()->create();
        $enrollment = $this->enroll($user, 'completed', 'ready_to_ship', ['address_snapshot' => [
            'address_line1' => '12 Jalan Ampang',
            'address_line2' => 'Unit 3A',
            'city' => 'Kuala Lumpur',
            'state' => 'Selangor',
            'postcode' => '50450',
            'country' => 'Malaysia',
        ]]);

        Livewire::actingAs($user)->test(EnrolledChallenge::class, ['enrollment' => $enrollment])
            ->assertSeeInOrder(['12 Jalan Ampang', 'Unit 3A', '50450 Kuala Lumpur', 'Selangor', 'Malaysia'])
            ->assertSee('Your medal')
            ->assertDontSee('Medal Pipeline');

        $claim = $this->enroll($user, 'completed', 'pending');
        $html = Livewire::actingAs($user)->test(EnrolledChallenge::class, ['enrollment' => $claim])->html();

        $this->assertSame(1, substr_count($html, 'href="'.route('medal-request', $claim).'"'));
    }

    public function test_long_solve_history_is_collapsed(): void
    {
        $user = User::factory()->create();
        $enrollment = $this->enroll($user, 'active', puzzles: 8);
        $this->solve($user, $enrollment, 7);

        $html = Livewire::actingAs($user)->test(EnrolledChallenge::class, ['enrollment' => $enrollment])
            ->assertSee('Show 2 earlier')
            ->html();

        $this->assertSame(1, substr_count($html, 'href="'.route('play', $enrollment).'"'));
    }

    public function test_puzzle_progress_relation_is_right_lazily_and_eagerly(): void
    {
        $challenge = Challenge::factory()->create();
        [$first, $second] = User::factory()->count(2)->create();
        $challenge->puzzles()->attach(Puzzle::factory()->count(2)->create()->mapWithKeys(fn (Puzzle $puzzle, int $i) => [$puzzle->id => ['sequence' => $i + 1]])->all());

        $enrollments = collect([$first, $second])->map(fn (User $user): Enrollment => Enrollment::create([
            'user_id' => $user->id,
            'challenge_id' => $challenge->id,
            'status' => 'active',
        ]));

        $this->solve($first, $enrollments[0], 2);
        $this->solve($second, $enrollments[1], 1);

        $this->assertCount(2, Enrollment::find($enrollments[0]->id)->puzzleProgress);
        $this->assertSame([2, 1], Enrollment::with('puzzleProgress')->orderBy('id')->get()->map(fn (Enrollment $e) => $e->puzzleProgress->count())->all());
        $this->assertSame([2, 1], Enrollment::withCount('puzzleProgress')->orderBy('id')->get()->pluck('puzzle_progress_count')->all());
    }

    public function test_payment_wording_follows_whether_payment_is_open(): void
    {
        $user = User::factory()->create();
        $enrollment = $this->enroll($user, 'active');
        $order = $this->order($user, $enrollment, 'pending', 'MYR', 79.90);
        $link = 'href="'.route('checkout.show', $order->id).'"';

        foreach ([true, false] as $open) {
            Settings::set('payments', ['sandbox_mode' => $open]);

            $dashboard = Livewire::actingAs($user)->test(Dashboard::class);
            $pages = [
                $dashboard->html(),
                $dashboard->call('setTab', 'orders')->html(),
                Livewire::actingAs($user)->test(EnrolledChallenge::class, ['enrollment' => $enrollment])->html(),
            ];

            foreach ($pages as $html) {
                $this->assertStringContainsString($link, $html);
                $this->assertSame($open, str_contains($html, 'Complete payment'));
                $this->assertSame(! $open, str_contains($html, 'View order'));
                $this->assertSame(! $open, str_contains($html, 'Online payment isn'));
            }
        }
    }

    public function test_private_profile_shares_the_public_challenge_page(): void
    {
        $user = User::factory()->create(['username' => 'quietplayer', 'profile_is_public' => false]);
        $enrollment = $this->enroll($user, 'completed');
        $this->solve($user, $enrollment);
        $url = route('challenges.show', $enrollment->challenge);

        Livewire::actingAs($user)->test(PuzzlePlayer::class, ['enrollment' => $enrollment])
            ->assertSee('Share your win')
            ->assertSee('&url='.rawurlencode($url), false)
            ->assertSee('copyShareLink('.Js::from($url).')', false)
            ->assertDontSee(rawurlencode(route('dashboard')), false)
            ->assertDontSee('View your public profile');
    }

    public function test_public_profile_is_shared_by_username(): void
    {
        $user = User::factory()->create(['username' => 'openplayer', 'profile_is_public' => true]);
        $enrollment = $this->enroll($user, 'completed');
        $this->solve($user, $enrollment);
        $url = url('/u/openplayer');

        $this->assertSame($url, route('profile.show', $user));

        Livewire::actingAs($user)->test(PuzzlePlayer::class, ['enrollment' => $enrollment])
            ->assertSee('&url='.rawurlencode($url), false)
            ->assertSee('copyShareLink('.Js::from($url).')', false)
            ->assertSee('View your public profile');
    }

    /**
     * @param  array<string, mixed>  $fulfillment
     */
    private function enroll(User $user, string $status, ?string $fulfillmentStatus = null, array $fulfillment = [], int $puzzles = 1): Enrollment
    {
        $challenge = Challenge::factory()->create();
        $challenge->puzzles()->attach(Puzzle::factory()->count($puzzles)->create()->mapWithKeys(fn (Puzzle $puzzle, int $i) => [$puzzle->id => ['sequence' => $i + 1]])->all());

        $enrollment = Enrollment::create([
            'user_id' => $user->id,
            'challenge_id' => $challenge->id,
            'status' => $status,
            'activated_at' => now(),
            'completed_at' => $status === 'completed' ? now() : null,
        ]);

        if ($fulfillmentStatus !== null) {
            Fulfillment::create(['enrollment_id' => $enrollment->id, 'status' => $fulfillmentStatus] + $fulfillment);
        }

        return $enrollment;
    }

    private function solve(User $user, Enrollment $enrollment, int $count = 1): void
    {
        foreach ($enrollment->challenge->puzzles()->take($count)->get() as $puzzle) {
            PuzzleProgress::create([
                'user_id' => $user->id,
                'challenge_id' => $enrollment->challenge_id,
                'puzzle_id' => $puzzle->id,
                'solved_at' => now(),
            ]);
        }
    }

    private function order(User $user, Enrollment $enrollment, string $status, string $currency, float $amount): Order
    {
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'status' => $status,
            'currency' => $currency,
            'subtotal_amount' => $amount,
            'total_amount' => $amount,
        ]);

        $item = OrderItem::create([
            'order_id' => $order->id,
            'item_type' => 'challenge',
            'item_id' => $enrollment->challenge_id,
            'name_snapshot' => $enrollment->challenge->name,
            'sku_snapshot' => $enrollment->challenge->sku,
            'unit_price' => $amount,
            'quantity' => 1,
            'line_total' => $amount,
        ]);

        $enrollment->update(['order_item_id' => $item->id]);

        return $order;
    }
}
