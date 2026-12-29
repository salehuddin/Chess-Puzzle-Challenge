<?php

namespace Tests\Feature;

use App\Models\Challenge;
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
}
