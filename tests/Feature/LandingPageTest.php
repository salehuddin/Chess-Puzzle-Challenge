<?php

namespace Tests\Feature;

use App\Models\Bundle;
use App\Models\Challenge;
use App\Models\Enrollment;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_has_no_invented_claims(): void
    {
        Challenge::factory()->create(['is_active' => true]);

        $response = $this->get('/')->assertOk();

        foreach ([
            '100 puzzles', '#100', 'all 100', '/ 100', '87.9', '1,200', '80+', 'worldwide',
            'global shipping', 'anywhere in the world', 'Rated 4', 'Winter 2026', 'Winter Beginner',
            'Purchasing Power', 'Real proof', 'money-back', '25%', 'custom-made', 'best-value',
        ] as $claim) {
            $response->assertDontSee($claim, false);
            $this->assertStringNotContainsStringIgnoringCase($claim, $response->getContent());
        }

        $response->assertSee('Shipped within Malaysia');
    }

    public function test_home_cards_label_free_and_paid_rewards_correctly(): void
    {
        $free = Challenge::factory()->create(['name' => 'Free Home Challenge', 'is_active' => true, 'price_myr' => 0, 'price_usd' => 0, 'description' => 'A free set.']);
        $paid = Challenge::factory()->create(['name' => 'Paid Home Challenge', 'is_active' => true, 'price_myr' => 79.90, 'price_usd' => 19.99, 'description' => 'A paid set.']);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('Paid challenges earn a unique physical medal shipped within Malaysia; free ones earn a digital sticker.', $html);
        $this->assertStringContainsString('Free challenges earn the digital sticker only.', $html);

        preg_match('/'.preg_quote($free->name, '/').'<\/h3>(.*?)id="btn-challenge-'.$free->id.'"/s', $html, $freeCard);
        $this->assertNotEmpty($freeCard, 'Free home card not found.');
        $this->assertStringContainsString('Digital sticker', $freeCard[1]);
        $this->assertStringNotContainsString('ONE-TIME', $freeCard[1]);

        preg_match('/'.preg_quote($paid->name, '/').'<\/h3>(.*?)id="btn-challenge-'.$paid->id.'"/s', $html, $paidCard);
        $this->assertNotEmpty($paidCard, 'Paid home card not found.');
        $this->assertStringContainsString('ONE-TIME', $paidCard[1]);
        $this->assertStringNotContainsString('Digital sticker', $paidCard[1]);
    }

    public function test_how_it_works_renders_one_ordered_set_of_cards(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        // One list for every screen size, and not named "stack": daisyUI styles that class.
        $this->assertSame(1, substr_count($html, '<ol class="how-stack '));
        $this->assertSame(4, substr_count($html, 'class="how-card"'));
        $this->assertSame(1, substr_count($html, 'Four steps. One medal.'));
    }

    public function test_home_faq_matches_the_play_screen_rules(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Any checkmate counts as the solution')
            ->assertSee('Hints are free')
            ->assertSee('you can show the solution in every challenge')
            ->assertSee('unless the challenge sets another number')
            ->assertDontSee('visual hint highlights the piece to move')
            ->assertDontSee('the piece to move will be highlighted');
    }

    public function test_bundles_show_their_real_saving(): void
    {
        $this->makeBundle(price: 150, challengePrices: [100, 89.50]);

        $this->get('/')->assertOk()->assertSee('Save RM 39.50');
        $this->get('/challenges')->assertOk()->assertSee('Save RM 39.50');

        $this->get('/')->assertSee('save up to RM 39.50');
    }

    public function test_bundles_that_are_not_cheaper_claim_no_saving(): void
    {
        $this->makeBundle(price: 200, challengePrices: [100, 89.50]);

        foreach (['/', '/challenges'] as $page) {
            $this->get($page)
                ->assertOk()
                ->assertSee('Test Bundle')
                ->assertDontSee('save up to')
                ->assertDontSee('Save More');
        }

        $this->get('/')->assertDontSee('Save RM');
        $this->get('/challenges')->assertDontSee('Save RM');
    }

    public function test_reviews_section_and_links_are_hidden_without_public_reviews(): void
    {
        $this->makeReview(['body' => 'Private words', 'is_public' => false]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('id="testimonials"', false)
            ->assertDontSee('href="#testimonials"', false)
            ->assertDontSee('Private words');
    }

    public function test_only_public_submitted_reviews_are_shown(): void
    {
        $this->makeReview(['body' => 'Public words <script>alert(1)</script>', 'is_public' => true]);
        $this->makeReview(['body' => 'Private words', 'is_public' => false]);
        $this->makeReview(['body' => 'Pending words', 'is_public' => true, 'status' => 'pending']);

        $this->get('/')
            ->assertOk()
            ->assertSee('id="testimonials"', false)
            ->assertSee('href="#testimonials"', false)
            ->assertSee('Public words')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('Private words')
            ->assertDontSee('Pending words');
    }

    public function test_reviews_show_only_the_reviewers_first_name(): void
    {
        $review = $this->makeReview(['body' => 'Great series', 'is_public' => true]);
        $review->user->update(['name' => '  Aminah   Zainalabidin ']);

        $this->get('/')
            ->assertOk()
            ->assertSee('— Aminah')
            ->assertDontSee('Zainalabidin');
    }

    /**
     * @param  list<float|int>  $challengePrices
     */
    private function makeBundle(float $price, array $challengePrices): void
    {
        $bundle = Bundle::factory()->create(['name' => 'Test Bundle', 'description' => 'Two series.', 'price_myr' => $price]);

        foreach ($challengePrices as $i => $challengePrice) {
            $challenge = Challenge::factory()->create(['price_myr' => $challengePrice]);
            $bundle->challenges()->attach($challenge, ['sort_order' => $i]);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeReview(array $attributes): Review
    {
        $user = User::factory()->create();
        $challenge = Challenge::factory()->create();
        $enrollment = Enrollment::create([
            'user_id' => $user->id,
            'challenge_id' => $challenge->id,
            'status' => 'completed',
        ]);

        return Review::factory()->create($attributes + [
            'user_id' => $user->id,
            'challenge_id' => $challenge->id,
            'enrollment_id' => $enrollment->id,
        ]);
    }
}
