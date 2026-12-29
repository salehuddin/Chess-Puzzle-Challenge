<?php

namespace Tests\Feature\Filament;

use App\Models\Challenge;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ChallengePageHeadingTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * Covers the overridden Filament page view, which must be kept in step with
     * the installed Filament version.
     */
    public function test_challenge_record_pages_render_the_tab_heading(): void
    {
        $this->seed(RolesSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $challenge = Challenge::factory()->create();

        $this->actingAs($admin)
            ->get("/admin/challenges/{$challenge->getRouteKey()}/edit")
            ->assertOk()
            ->assertSee('fi-page-challenge-tab-heading', false);
    }
}
