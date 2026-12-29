<?php

namespace Tests\Feature;

use App\Filament\Resources\Challenges\Pages\CreateChallenge;
use App\Filament\Resources\Challenges\Pages\EditChallenge;
use App\Filament\Resources\Challenges\Pages\ListChallenges;
use App\Livewire\ChallengeIndex;
use App\Livewire\ChallengeShow;
use App\Livewire\HallOfFame;
use App\Models\Bundle;
use App\Models\Challenge;
use App\Models\Enrollment;
use App\Models\Puzzle;
use App\Models\Review;
use App\Models\Sticker;
use App\Models\User;
use App\Support\NavigationMode;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ChallengeVisibilityTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const HIDDEN = [
        'Draft' => ['status' => 'draft'],
        'Archived' => ['status' => 'archived'],
        'Switched off' => ['is_active' => false],
    ];

    public function test_only_public_challenges_are_listed(): void
    {
        $public = Challenge::factory()->create(['name' => 'Open Door']);
        $hidden = collect(self::HIDDEN)->map(fn (array $attributes, string $reason) => Challenge::factory()->create($attributes + ['name' => "Secret {$reason}"]));

        foreach ($hidden as $challenge) {
            $author = User::factory()->create();
            $enrollment = Enrollment::create(['user_id' => $author->id, 'challenge_id' => $challenge->id, 'status' => 'completed']);
            Review::factory()->public()->create([
                'enrollment_id' => $enrollment->id, 'user_id' => $author->id,
                'challenge_id' => $challenge->id, 'body' => "Review of {$challenge->name}",
            ]);
        }

        foreach ([route('home'), route('challenges.index')] as $url) {
            $this->get($url)->assertOk()->assertSee('Open Door')->assertDontSee('Secret ');
        }

        Livewire::actingAs(User::factory()->create())->test(HallOfFame::class)
            ->assertSee($public->name)
            ->assertDontSee('Secret ');

        $this->assertSame([$public->id], Challenge::available()->pluck('id')->all());
    }

    public function test_the_page_of_a_hidden_challenge_is_for_staff_and_enrolled_players(): void
    {
        $this->seed(RolesSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        foreach (self::HIDDEN as $reason => $attributes) {
            $challenge = Challenge::factory()->create($attributes);
            $player = User::factory()->create();
            Enrollment::create(['user_id' => $player->id, 'challenge_id' => $challenge->id, 'status' => 'active']);

            $this->app['auth']->forgetGuards();
            $this->get(route('challenges.show', $challenge))->assertNotFound();
            $this->actingAs(User::factory()->create())->get(route('challenges.show', $challenge))->assertNotFound();
            $this->actingAs($player)->get(route('challenges.show', $challenge))->assertOk()->assertDontSee('only staff can see this');
            $this->actingAs($admin)->get(route('challenges.show', $challenge))->assertOk()->assertSee("{$reason}, only staff can see this");

            $this->assertSame(route('challenges.index'), $challenge->publicUrl());
        }

        $public = Challenge::factory()->create();
        $this->assertSame(route('challenges.show', $public), $public->publicUrl());
        $this->actingAs($admin)->get(route('challenges.show', $public))->assertDontSee('only staff can see this');
    }

    public function test_an_enrolled_player_keeps_every_page_of_a_hidden_challenge(): void
    {
        $player = User::factory()->create(['username' => 'keeper', 'profile_is_public' => true]);
        $challenge = Challenge::factory()->create();
        $challenge->puzzles()->attach(Puzzle::factory()->create(), ['sequence' => 1]);
        $enrollment = Enrollment::create(['user_id' => $player->id, 'challenge_id' => $challenge->id, 'status' => 'completed', 'completed_at' => now()]);
        Sticker::create(['user_id' => $player->id, 'challenge_id' => $challenge->id, 'unlocked_at' => now()]);
        $challenge->update(['status' => 'draft']);

        $this->actingAs($player)->get(route('enrollments.show', $enrollment))->assertOk();
        $this->actingAs($player)->get(route('play', $enrollment))->assertOk();
        $this->actingAs($player)->get(route('hall-of-fame'))->assertOk()->assertSee($challenge->name);

        // Strangers following a finished player's profile must not hit a 404.
        $this->app['auth']->forgetGuards();
        $this->get(route('profile.show', $player))->assertOk()
            ->assertSee('href="'.route('challenges.index').'"', false)
            ->assertDontSee('href="'.route('challenges.show', $challenge).'"', false);
    }

    public function test_an_open_page_stops_answering_once_the_challenge_is_hidden(): void
    {
        $challenge = Challenge::factory()->create();
        $page = Livewire::test(ChallengeShow::class, ['challenge' => $challenge]);
        $challenge->update(['status' => 'draft']);

        $page->call('$refresh')->assertNotFound();
    }

    public function test_a_bundle_needs_to_be_active_with_only_public_challenges(): void
    {
        $good = $this->bundle('Good Pack');
        $off = $this->bundle('Off Pack', ['is_active' => false]);
        $leaky = $this->bundle('Leaky Pack', [], ['status' => 'draft']);
        $player = User::factory()->create();

        Livewire::test(ChallengeIndex::class)
            ->assertSee('Good Pack')
            ->assertDontSee('Off Pack')
            ->assertDontSee('Leaky Pack');
        $this->get(route('home'))->assertDontSee(route('bundles.enroll', $leaky));

        foreach ([$off, $leaky] as $bundle) {
            $this->app['auth']->forgetGuards();
            $this->get(route('bundles.enroll', $bundle))->assertRedirect(route('challenges.index'));

            $this->actingAs($player)->followingRedirects()->get(route('bundles.enroll', $bundle))
                ->assertOk()
                ->assertSee('that bundle isn&#039;t available right now', false);
        }

        $this->assertSame(0, $player->orders()->count());

        $this->actingAs($player)->get(route('bundles.enroll', $good));
        $this->assertSame(1, $player->orders()->count());
    }

    public function test_both_admin_pages_set_visibility_and_play_rules(): void
    {
        $this->seed(RolesSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        Livewire::actingAs($admin)->test(CreateChallenge::class)
            ->assertFormSet(['status' => 'draft', 'is_active' => true])
            ->fillForm([
                'name' => 'Made In Admin', 'slug' => 'made-in-admin', 'price_usd' => 0, 'price_myr' => 0,
                'status' => 'draft', 'puzzle_navigation_mode' => NavigationMode::StrictSkip->value,
                'skip_token_count' => 2, 'autosolve_threshold' => 4,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $challenge = Challenge::where('slug', 'made-in-admin')->sole();
        $this->assertSame(['draft', 2, 4], [$challenge->status, $challenge->skip_token_count, $challenge->autosolve_threshold]);

        // Publishing needs a puzzle and, at 0/0, the free confirmation.
        $challenge->puzzles()->attach(Puzzle::factory()->create(), ['sequence' => 1]);
        Livewire::actingAs($admin)->test(EditChallenge::class, ['record' => $challenge->getRouteKey()])
            ->fillForm(['status' => 'published', 'confirm_free' => true])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertTrue($challenge->fresh()->isAvailable());

        Livewire::actingAs($admin)->test(EditChallenge::class, ['record' => $challenge->getRouteKey()])
            ->assertFormFieldIsVisible('skip_token_count')
            ->fillForm([
                'status' => 'draft', 'is_active' => false,
                'puzzle_navigation_mode' => NavigationMode::Free->value, 'autosolve_threshold' => 7,
            ])
            ->assertFormFieldIsHidden('skip_token_count')
            ->call('save')
            ->assertHasNoFormErrors();

        $challenge->refresh();
        $this->assertSame(
            ['draft', false, NavigationMode::Free, 7],
            [$challenge->status, $challenge->is_active, $challenge->puzzle_navigation_mode, $challenge->autosolve_threshold],
        );

        $public = Challenge::factory()->create();
        Livewire::actingAs($admin)->test(ListChallenges::class)
            ->assertTableColumnStateSet('visibility', 'Hidden: draft', $challenge)
            ->assertTableColumnStateSet('visibility', 'Public', $public);
    }

    /**
     * @param  array<string, mixed>  $bundle
     * @param  array<string, mixed>  $challenge
     */
    private function bundle(string $name, array $bundle = [], array $challenge = []): Bundle
    {
        $model = Bundle::factory()->create($bundle + ['name' => $name]);
        $model->challenges()->attach(Challenge::factory()->hasAttached(Puzzle::factory(), ['sequence' => 1], 'puzzles')->create(), ['sort_order' => 1]);
        $model->challenges()->attach(Challenge::factory()->hasAttached(Puzzle::factory(), ['sequence' => 1], 'puzzles')->create($challenge), ['sort_order' => 2]);

        return $model;
    }
}
