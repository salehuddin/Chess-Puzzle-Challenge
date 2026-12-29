<?php

namespace Tests\Feature;

use App\Models\Challenge;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ChallengePageCopyTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_challenge_page_claims_no_missing_features(): void
    {
        $challenge = Challenge::factory()->create([
            'is_active' => true,
            'faq' => null,
            'medal_artwork' => 'medals/test.png',
        ]);

        $response = $this->get(route('challenges.show', $challenge))->assertOk();

        foreach (['Placeholder copy', 'invite friends', 'with a team', 'community forum', 'Admin users', 'business days', 'hand-crafted', 'small batches', 'fulfillment center'] as $claim) {
            $this->assertStringNotContainsStringIgnoringCase($claim, $response->getContent());
        }

        $response->assertSee('Solved puzzles are saved to your account');
        $response->assertSee('Custom designed, in limited stock.');
        $response->assertSee('One-time payment');
        $response->assertDontSee('Lifetime access');
        $response->assertDontSee('What this challenge is about');
        $response->assertDontSee('>Free</p>', false);
        $this->assertStringNotContainsStringIgnoringCase('series', $response->getContent());
    }

    public function test_paid_challenge_page_still_promises_its_medal_and_shipping(): void
    {
        $challenge = Challenge::factory()->create([
            'is_active' => true,
            'faq' => null,
            'medal_artwork' => 'medals/test.png',
            'price_myr' => 79.90,
            'price_usd' => 19.99,
        ]);

        $this->get(route('challenges.show', $challenge))
            ->assertOk()
            ->assertSee('Physical medal shipped')
            ->assertSee('Shipped within Malaysia')
            ->assertSee('Four steps. One medal.')
            ->assertSee('One-time payment')
            ->assertSee('The finisher')
            ->assertDontSee('Digital sticker on completion')
            ->assertDontSee('Three steps. One sticker.');
    }

    public function test_free_challenge_page_has_no_medal_or_shipping_copy(): void
    {
        $challenge = Challenge::factory()->create([
            'is_active' => true,
            'faq' => null,
            'medal_artwork' => 'medals/test.png',
            'price_myr' => 0,
            'price_usd' => 0,
        ]);

        $response = $this->get(route('challenges.show', $challenge))->assertOk();

        $response->assertSee('Digital sticker on completion')
            ->assertSee('Free to play')
            ->assertSee('Three steps. One sticker.')
            ->assertDontSee('Physical medal shipped')
            ->assertDontSee('One-time payment')
            ->assertDontSee('Four steps. One medal.')
            ->assertDontSee('the medal')
            ->assertDontSee('id="medal"', false);

        $html = $response->getContent();
        // The shared header/menu and footer keep their site-wide wording, and
        // Livewire's snapshot attribute serialises component state, not copy.
        $html = preg_replace('/<footer\b.*?<\/footer>/s', '', $html);
        $html = preg_replace('/<header\b.*?<\/header>/s', '', $html);
        $html = preg_replace('/\swire:(snapshot|effects)="[^"]*"/', '', $html);

        $text = strip_tags($html);
        $this->assertStringNotContainsStringIgnoringCase('medal', $text);
        $this->assertDoesNotMatchRegularExpression('/\b(ship|ships|shipped|shipping|warehouse|courier|tracking|delivery|delivered)\b/i', $text);
    }

    public function test_free_challenge_page_offers_start_for_free_without_checkout(): void
    {
        $challenge = Challenge::factory()->create(['is_active' => true, 'price_myr' => 0, 'price_usd' => 0]);
        $enrollUrl = route('challenges.enroll', $challenge, absolute: false);

        $this->get(route('challenges.show', $challenge))
            ->assertOk()
            ->assertSee('Get started')
            ->assertSee('Free to play. No payment needed.')
            ->assertDontSee('Enroll now')
            ->assertDontSee('Complete payment');

        $user = User::factory()->create();

        $this->actingAs($user)->get(route('challenges.show', $challenge))
            ->assertOk()
            ->assertSee('Start for free')
            ->assertSee('Free to play. No payment needed.')
            ->assertSee('href="'.$enrollUrl.'"', false)
            ->assertDontSee('Enroll now')
            ->assertDontSee('Complete payment');
    }

    public function test_free_challenge_page_shows_start_for_free_for_an_old_unpaid_order(): void
    {
        $user = User::factory()->create();
        $challenge = Challenge::factory()->create(['is_active' => true, 'price_myr' => 0, 'price_usd' => 0]);

        $order = Order::factory()->create(['user_id' => $user->id, 'status' => 'pending']);
        $item = OrderItem::create([
            'order_id' => $order->id,
            'item_type' => 'challenge',
            'item_id' => $challenge->id,
            'name_snapshot' => $challenge->name,
            'sku_snapshot' => $challenge->sku,
            'unit_price' => 0,
            'quantity' => 1,
            'line_total' => 0,
        ]);
        Enrollment::create([
            'user_id' => $user->id,
            'challenge_id' => $challenge->id,
            'status' => 'active',
            'order_item_id' => $item->id,
        ]);

        $enrollUrl = route('challenges.enroll', $challenge, absolute: false);

        $this->actingAs($user)->get(route('challenges.show', $challenge))
            ->assertOk()
            ->assertSee('Start for free')
            ->assertSee('href="'.$enrollUrl.'"', false)
            ->assertDontSee('Complete payment')
            ->assertDontSee('Finish your enrollment')
            ->assertDontSee('One-time payment');
    }

    public function test_free_challenge_page_keeps_the_enrolled_states(): void
    {
        $user = User::factory()->create();
        $challenge = Challenge::factory()->create(['is_active' => true, 'price_myr' => 0, 'price_usd' => 0]);

        $order = Order::factory()->create(['user_id' => $user->id, 'status' => 'paid']);
        $item = OrderItem::create([
            'order_id' => $order->id,
            'item_type' => 'challenge',
            'item_id' => $challenge->id,
            'name_snapshot' => $challenge->name,
            'sku_snapshot' => $challenge->sku,
            'unit_price' => 0,
            'quantity' => 1,
            'line_total' => 0,
        ]);
        Enrollment::create([
            'user_id' => $user->id,
            'challenge_id' => $challenge->id,
            'status' => 'active',
            'activated_at' => now(),
            'order_item_id' => $item->id,
        ]);

        $this->actingAs($user)->get(route('challenges.show', $challenge))
            ->assertOk()
            ->assertSee('Continue playing')
            ->assertDontSee('Start for free')
            ->assertDontSee('Complete payment');
    }

    public function test_paid_challenge_page_keeps_enroll_now_for_signed_in_players(): void
    {
        $challenge = Challenge::factory()->create(['is_active' => true, 'price_myr' => 79.90, 'price_usd' => 19.99]);
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('challenges.show', $challenge))
            ->assertOk()
            ->assertSee('Enroll now')
            ->assertDontSee('Start for free')
            ->assertDontSee('Free to play. No payment needed.');
    }

    public function test_challenge_list_cards_show_the_right_reward_label(): void
    {
        $free = Challenge::factory()->create(['name' => 'Free Test Challenge', 'is_active' => true, 'price_myr' => 0, 'price_usd' => 0]);
        $paid = Challenge::factory()->create(['name' => 'Paid Test Challenge', 'is_active' => true, 'price_myr' => 79.90, 'price_usd' => 19.99]);

        $response = $this->get(route('challenges.index'))->assertOk();
        $response->assertSee('Paid challenges earn a physical medal; free ones earn a digital sticker.');

        $html = $response->getContent();

        preg_match('/wire:key="challenge-'.$free->id.'"(.*?)(?=wire:key="challenge-|wire:key="bundle-|<\/section>)/s', $html, $freeCard);
        $this->assertNotEmpty($freeCard, 'Free challenge card not found.');
        $this->assertStringContainsString('Digital sticker', $freeCard[1]);
        $this->assertStringNotContainsString('Physical medal', $freeCard[1]);

        preg_match('/wire:key="challenge-'.$paid->id.'"(.*?)(?=wire:key="challenge-|wire:key="bundle-|<\/section>)/s', $html, $paidCard);
        $this->assertNotEmpty($paidCard, 'Paid challenge card not found.');
        $this->assertStringContainsString('Physical medal', $paidCard[1]);
        $this->assertStringNotContainsString('Digital sticker', $paidCard[1]);
    }
}
