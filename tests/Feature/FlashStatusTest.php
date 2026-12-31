<?php

namespace Tests\Feature;

use App\Models\Challenge;
use App\Models\Puzzle;
use App\Models\User;
use App\Services\Settings;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlashStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_the_message_after_an_enrollment_redirect(): void
    {
        Settings::set('payments', ['sandbox_mode' => false]);

        $this->seed(RolesSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('editor');
        $challenge = Challenge::factory()->hasAttached(Puzzle::factory(), ['sequence' => 1], 'puzzles')->create(['is_active' => true]);

        $this->actingAs($user)
            ->followingRedirects()
            ->get(route('challenges.enroll', $challenge))
            ->assertOk()
            ->assertSee('role="status"', false)
            ->assertSee('Your order has been saved, but online payment is not open yet.');
    }

    public function test_play_page_shows_the_sandbox_payment_success_message_once(): void
    {
        Settings::set('payments', ['sandbox_mode' => true]);

        $user = User::factory()->create();
        $challenge = Challenge::factory()->create(['is_active' => true]);
        $challenge->puzzles()->attach(Puzzle::factory()->create(), ['sequence' => 1]);

        $this->actingAs($user)->get(route('challenges.enroll', $challenge));
        $order = $user->orders()->firstOrFail();

        $response = $this->actingAs($user)
            ->followingRedirects()
            ->post(route('checkout.pay', $order))
            ->assertOk();

        $this->assertSame(1, substr_count($response->getContent(), 'Sandbox payment successful!'));
    }

    public function test_status_message_is_escaped(): void
    {
        $this->actingAs(User::factory()->create())
            ->withSession(['status' => '<script>alert(1)</script>'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('<script>alert(1)</script>');
    }

    public function test_internal_status_keys_are_not_shown_raw_on_the_profile_page(): void
    {
        $user = User::factory()->create();

        foreach (['profile-updated', 'password-updated', 'verification-link-sent'] as $key) {
            $this->actingAs($user)
                ->withSession(['status' => $key])
                ->get(route('profile.edit'))
                ->assertOk()
                ->assertDontSee('role="status"', false);
        }
    }
}
