<?php

namespace Tests\Feature;

use App\Livewire\EnrolledChallenge;
use App\Models\Challenge;
use App\Models\Enrollment;
use App\Models\Fulfillment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Puzzle;
use App\Models\Sticker;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PlayerPageFixesTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_sticker_relation_is_right_lazily_and_eagerly_and_never_leaks_between_users(): void
    {
        $challenge = Challenge::factory()->create();
        [$winner, $other, $locked] = User::factory()->count(3)->create();

        $enrollments = collect([$winner, $other, $locked])->map(fn (User $user): Enrollment => $this->enroll($user, $challenge));

        $sticker = Sticker::create(['user_id' => $winner->id, 'challenge_id' => $challenge->id, 'unlocked_at' => now()]);
        Sticker::create(['user_id' => $locked->id, 'challenge_id' => $challenge->id, 'unlocked_at' => null]);

        $this->assertSame($sticker->id, Enrollment::find($enrollments[0]->id)->sticker?->id);
        $this->assertNull(Enrollment::find($enrollments[1]->id)->sticker);
        $this->assertNull(Enrollment::find($enrollments[2]->id)->sticker);

        $eager = Enrollment::with('sticker')->orderBy('id')->get();
        $this->assertSame([$sticker->id, null, null], $eager->map(fn (Enrollment $enrollment) => $enrollment->sticker?->id)->all());

        $this->assertSame($sticker->id, Enrollment::find($enrollments[0]->id)->load('sticker')->sticker?->id);
        $this->assertSame([$enrollments[0]->id], Enrollment::has('sticker')->pluck('id')->all());
    }

    public function test_status_page_shows_the_earned_sticker(): void
    {
        $user = User::factory()->create();
        $challenge = Challenge::factory()->create();
        $challenge->puzzles()->attach(Puzzle::factory()->create(), ['sequence' => 1]);
        $enrollment = $this->enroll($user, $challenge, 'completed');
        Sticker::create(['user_id' => $user->id, 'challenge_id' => $challenge->id, 'unlocked_at' => now()]);

        Livewire::actingAs($user)->test(EnrolledChallenge::class, ['enrollment' => $enrollment])
            ->assertSee('Sticker earned')
            ->assertDontSee('Sticker to earn');

        $this->actingAs($user)->get(route('enrollments.show', $enrollment))
            ->assertOk()
            ->assertSee('Sticker earned')
            ->assertSee('--progress-cols: 1', false)
            ->assertSee('<title>'.e($challenge->name).' status — Chess Puzzle Challenge</title>', false);
    }

    public function test_signed_in_pages_have_their_own_titles(): void
    {
        $user = User::factory()->create();
        $challenge = Challenge::factory()->create();
        $challenge->puzzles()->attach(Puzzle::factory()->create(), ['sequence' => 1]);
        $active = $this->enroll($user, $challenge);
        $completed = $this->enroll($user, Challenge::factory()->create(), 'completed');
        Fulfillment::create(['enrollment_id' => $completed->id, 'status' => 'pending']);

        $pages = [
            route('dashboard') => 'Dashboard',
            route('hall-of-fame') => 'Hall of Fame',
            route('play', $active) => 'Play '.$challenge->name,
            route('medal-request', $completed) => 'Request your medal',
            route('notifications.index') => 'Notifications',
        ];

        foreach ($pages as $url => $title) {
            $this->actingAs($user)->get($url)
                ->assertOk()
                ->assertSee('<title>'.e($title).' — Chess Puzzle Challenge</title>', false);
        }
    }

    public function test_challenge_page_shows_price_and_one_join_heading(): void
    {
        $challenge = Challenge::factory()->create(['is_active' => true, 'price_myr' => 79.90, 'price_usd' => 19.99]);

        // The stats row shows the price to everyone; the buy card and sticky bar add one each.
        $prices = fn ($response): int => substr_count($response->getContent(), 'RM 79.90');

        $guest = $this->get(route('challenges.show', $challenge))
            ->assertOk()
            ->assertSee('RM 79.90')
            ->assertSee('or USD 19.99')
            ->assertSee('Get started')
            ->assertSee('Log in')
            ->assertDontSee('Register to Enroll')
            ->assertDontSee('custom-make');

        $this->assertSame(1, substr_count($guest->getContent(), 'Join this challenge'));

        $user = User::factory()->create();
        $this->assertSame(3, $prices($guest));
        $this->assertSame(3, $prices($this->actingAs($user)->get(route('challenges.show', $challenge))));

        $this->enroll($user, $challenge);
        $this->assertSame(1, $prices($this->actingAs($user)->get(route('challenges.show', $challenge))));
    }

    public function test_piece_rating_uses_text_glyphs_and_exposes_the_selection(): void
    {
        $html = (string) $this->blade('<x-challenge.piece-rating label="Puzzle rating" selected="rating" on-pick="pick" />');

        foreach (["\u{265F}", "\u{265E}", "\u{265D}", "\u{265C}", "\u{265B}"] as $glyph) {
            $this->assertStringContainsString($glyph."\u{FE0E}", $html);
        }

        $this->assertStringContainsString('role="group"', $html);
        $this->assertStringContainsString('aria-label="Puzzle rating"', $html);
        $this->assertStringContainsString(':aria-pressed="(Number(rating) === 5).toString()"', $html);
        $this->assertStringContainsString('aria-label="Rate 5 of 5"', $html);
        $this->assertStringContainsString('@click="pick(5)"', $html);
        $this->assertStringNotContainsString('text-brand', $html);
    }

    public function test_read_only_piece_rating_is_a_single_labelled_image(): void
    {
        $html = (string) $this->blade('<x-challenge.piece-rating label="Puzzle rating" selected="4" />');

        $this->assertStringContainsString('role="img"', $html);
        $this->assertStringContainsString('aria-label="Puzzle rating: 4 out of 5"', $html);
        $this->assertStringNotContainsString('<button', $html);
    }

    public function test_pending_enrollment_shows_brand_button_on_the_challenge_page(): void
    {
        $user = User::factory()->create();
        $challenge = Challenge::factory()->create(['is_active' => true]);

        $enrollment = $this->enroll($user, $challenge);

        $order = Order::factory()->create(['user_id' => $user->id, 'status' => 'pending']);
        $item = OrderItem::create([
            'order_id' => $order->id,
            'item_type' => 'challenge',
            'item_id' => $challenge->id,
            'name_snapshot' => $challenge->name,
            'sku_snapshot' => $challenge->sku,
            'unit_price' => $challenge->price_usd,
            'quantity' => 1,
            'line_total' => $challenge->price_usd,
        ]);
        $enrollment->update(['order_item_id' => $item->id]);

        $response = $this->actingAs($user)->get(route('challenges.show', $challenge))->assertOk();

        $response->assertSee('Complete payment');
        $this->assertMatchesRegularExpression(
            '/<a[^>]*class="[^"]*\bbtn-brand\b[^"]*"[^>]*>\s*Complete payment\s*<\/a>/',
            $response->getContent()
        );
    }

    private function enroll(User $user, Challenge $challenge, string $status = 'active'): Enrollment
    {
        return Enrollment::create([
            'user_id' => $user->id,
            'challenge_id' => $challenge->id,
            'status' => $status,
            'activated_at' => now(),
            'completed_at' => $status === 'completed' ? now() : null,
        ]);
    }
}
