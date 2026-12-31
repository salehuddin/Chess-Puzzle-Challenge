<?php

namespace Tests\Feature;

use App\Console\Commands\InstallStarterChallenge;
use App\Livewire\PuzzlePlayer;
use App\Models\Challenge;
use App\Models\Enrollment;
use App\Models\Fulfillment;
use App\Models\Order;
use App\Models\Puzzle;
use App\Models\Sticker;
use App\Models\User;
use App\Support\NavigationMode;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Mockery;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\TestCase;

class InstallStarterChallengeTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeCommandRootCheck(false);
    }

    /**
     * Swap the command for a subclass whose root check returns the given answer,
     * so the suite behaves the same on Windows and inside root-run Linux containers.
     */
    private function fakeCommandRootCheck(bool $isRoot): void
    {
        $this->app->bind(InstallStarterChallenge::class, fn () => new class($isRoot) extends InstallStarterChallenge
        {
            public function __construct(private readonly bool $isRoot)
            {
                parent::__construct();
            }

            protected function isRunningAsRoot(): bool
            {
                return $this->isRoot;
            }
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function dataPuzzles(): array
    {
        return json_decode((string) file_get_contents(database_path('data/beginner-checkmates.json')), true)['puzzles'];
    }

    public function test_it_installs_a_draft_with_twelve_puzzles_and_artwork_that_guests_cannot_see(): void
    {
        Storage::fake('public');

        $buffer = new BufferedOutput;
        $exitCode = Artisan::call('challenges:install-starter', [], $buffer);
        $output = $buffer->fetch();

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('Created draft challenge "Beginner Checkmates"', $output);
        $this->assertStringContainsString('Attached 12 puzzles in order', $output);

        $challenge = Challenge::query()->sole();
        $data = $this->dataPuzzles();

        $this->assertSame('Beginner Checkmates', $challenge->name);
        $this->assertSame('beginner-checkmates', $challenge->slug);
        $this->assertSame(sprintf('CHAL-%05d', $challenge->id), $challenge->sku);
        $this->assertStringContainsString('Beginner', $challenge->name);
        $this->assertSame('draft', $challenge->status);
        $this->assertTrue($challenge->is_active);
        $this->assertSame(['0.00', '0.00'], [$challenge->price_usd, $challenge->price_myr]);
        $this->assertTrue($challenge->isFree());
        $this->assertFalse($challenge->awardsMedal());
        $this->assertFalse($challenge->isAvailable());
        $this->assertSame(NavigationMode::Strict, $challenge->puzzle_navigation_mode);
        $this->assertSame(3, $challenge->autosolve_threshold);
        $this->assertNotEmpty($challenge->description);
        $this->assertNotEmpty($challenge->meta_title);
        $this->assertNotEmpty($challenge->meta_description);
        $this->assertCount(6, $challenge->faq);
        $this->assertNotEmpty($challenge->content_blocks['blocks']);
        $blocks = json_encode($challenge->content_blocks);
        $faqs = json_encode($challenge->faq);
        $this->assertStringContainsString("Each puzzle starts with the opponent's move", $blocks);
        $this->assertStringNotContainsString('mistake', $blocks);

        // Easiest first only within each part, everywhere it is said.
        foreach ([$challenge->description, $challenge->meta_description, $blocks, $faqs] as $text) {
            $this->assertStringContainsString('easiest first within each part', $text);
        }

        // Hint wording in both the content and the FAQ.
        $hint = 'Tap Hint once to highlight the piece to move, and again to show where it goes.';
        $this->assertStringContainsString($hint, $blocks);
        $this->assertStringContainsString($hint, $faqs);
        $this->assertStringNotContainsString('show its square', $blocks.$faqs);

        // Nothing on a free challenge may promise a medal, shipping or a price.
        $copy = implode(' ', [
            $challenge->description,
            $challenge->meta_title,
            $challenge->meta_description,
            json_encode($challenge->content_blocks),
            json_encode($challenge->faq),
        ]);
        $this->assertDoesNotMatchRegularExpression('/\b(medal|medals|ship|ships|shipped|shipping|warehouse|courier|tracking|delivery|delivered|price)\b/i', $copy);

        // Puzzles are attached in the data file order, with every field coming from the file.
        $this->assertSame(12, $challenge->puzzles()->count());
        $this->assertSame(12, Puzzle::query()->count());

        $attached = $challenge->puzzles()->orderBy('challenge_puzzle.sequence')->get();
        $this->assertSame(range(1, 12), $attached->pluck('pivot.sequence')->map(fn ($sequence) => (int) $sequence)->all());
        $this->assertSame(array_column($data, 'lichess_id'), $attached->pluck('lichess_id')->all());

        foreach ($data as $index => $expected) {
            $puzzle = $attached[$index];
            $this->assertSame($expected['fen'], $puzzle->fen);
            $this->assertSame($expected['moves'], $puzzle->moves);
            $this->assertSame($expected['rating'], $puzzle->rating);
            $this->assertSame($expected['themes'], $puzzle->themes);
            $this->assertSame($expected['plays'], $puzzle->nb_plays);
            $this->assertSame($expected['game_url'], $puzzle->game_url);
        }

        // Artwork is copied onto the public disk under the admin upload directories.
        $this->assertSame('artworks/stickers/beginner-checkmates-sticker.png', $challenge->sticker_artwork);
        $this->assertSame('artworks/challenges/posters/beginner-checkmates-poster.png', $challenge->poster_image);
        Storage::disk('public')->assertExists($challenge->sticker_artwork);
        Storage::disk('public')->assertExists($challenge->poster_image);
        $this->assertSame(
            file_get_contents(resource_path('challenge-art/beginner-checkmates-sticker.png')),
            Storage::disk('public')->get($challenge->sticker_artwork),
        );
        $this->assertSame(
            file_get_contents(resource_path('challenge-art/beginner-checkmates-poster.png')),
            Storage::disk('public')->get($challenge->poster_image),
        );

        // Guests cannot see or join a draft.
        $this->get(route('challenges.show', $challenge))->assertNotFound();
        $this->get(route('challenges.enroll', $challenge))->assertNotFound();
        $this->get(route('challenges.index'))->assertOk()->assertDontSee('Beginner Checkmates');
    }

    public function test_a_second_run_changes_nothing(): void
    {
        Storage::fake('public');

        $this->assertSame(0, Artisan::call('challenges:install-starter'));
        $challenge = Challenge::query()->sole();

        $before = [
            'challenge' => $challenge->fresh()->toArray(),
            'puzzles' => Puzzle::query()->orderBy('id')->get()->toArray(),
            'pivots' => $challenge->puzzles()->orderBy('puzzles.id')->pluck('challenge_puzzle.sequence', 'puzzles.id')->all(),
            'files' => Storage::disk('public')->allFiles(),
        ];

        $exitCode = Artisan::call('challenges:install-starter');
        $output = Artisan::output();

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('already installed', $output);

        $this->assertSame($before['challenge'], $challenge->fresh()->toArray());
        $this->assertSame($before['puzzles'], Puzzle::query()->orderBy('id')->get()->toArray());
        $this->assertSame($before['pivots'], $challenge->puzzles()->orderBy('puzzles.id')->pluck('challenge_puzzle.sequence', 'puzzles.id')->all());
        $this->assertSame($before['files'], Storage::disk('public')->allFiles());
        $this->assertSame([1, 12], [Challenge::query()->count(), Puzzle::query()->count()]);
    }

    public function test_a_puzzle_already_in_the_table_is_reused_and_admin_edits_are_kept(): void
    {
        Storage::fake('public');
        $data = $this->dataPuzzles();
        $first = $data[0];

        $existing = Puzzle::query()->create([
            'lichess_id' => $first['lichess_id'],
            'fen' => $first['fen'],
            'moves' => $first['moves'],
            'rating' => 1234,
            'rating_deviation' => 0,
            'popularity' => 0,
            'nb_plays' => 999,
            'themes' => ['customTheme'],
            'game_url' => $first['game_url'],
        ]);

        $this->assertSame(0, Artisan::call('challenges:install-starter'));
        $output = Artisan::output();

        $this->assertStringContainsString('puzzles created: 11, reused by lichess_id: 1', $output);
        $this->assertSame(12, Puzzle::query()->count());

        $existing->refresh();
        $this->assertSame([1234, 999, ['customTheme']], [$existing->rating, $existing->nb_plays, $existing->themes]);

        $challenge = Challenge::query()->sole();
        $this->assertSame($existing->id, $challenge->puzzles()->orderBy('challenge_puzzle.sequence')->first()->id);

        // Admin edits: challenge details, prices and an extra puzzle in the middle of the order.
        $extra = Puzzle::factory()->create();
        $challenge->update([
            'description' => 'Edited by the admin.',
            'autosolve_threshold' => 5,
            'price_usd' => 9.99,
            'price_myr' => 39.90,
            'status' => 'published',
        ]);
        $challenge->puzzles()->attach($extra->id, ['sequence' => 13]);

        $before = $challenge->fresh()->toArray();

        $exitCode = Artisan::call('challenges:install-starter');

        $this->assertSame(0, $exitCode);
        $this->assertSame($before, $challenge->fresh()->toArray());
        $this->assertSame(13, $challenge->puzzles()->count());
        $this->assertTrue($challenge->puzzles()->where('puzzles.id', $extra->id)->exists());
        $this->assertSame(13, Puzzle::query()->count());
        $this->assertSame('Edited by the admin.', $challenge->fresh()->description);
        $this->assertSame(['9.99', '39.90'], [$challenge->fresh()->price_usd, $challenge->fresh()->price_myr]);
    }

    public function test_publish_makes_it_visible_free_and_a_sticker_only(): void
    {
        Storage::fake('public');

        $exitCode = Artisan::call('challenges:install-starter', ['--publish' => true]);
        $output = Artisan::output();
        $challenge = Challenge::query()->sole();

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('Published "Beginner Checkmates"', $output);
        $this->assertSame('published', $challenge->status);
        $this->assertTrue($challenge->isAvailable());
        $this->assertTrue($challenge->isFree());
        $this->assertFalse($challenge->awardsMedal());

        // Guests see the page, our journey and FAQ render, and nothing promises a medal.
        $page = $this->get(route('challenges.show', $challenge))
            ->assertOk()
            ->assertSee('Beginner Checkmates')
            ->assertSee('Twelve checkmates, easiest first')
            ->assertSee('What is Beginner Checkmates?')
            ->assertSee('digital sticker unlocks in your Hall of Fame')
            ->assertSee('Three steps. One sticker.')
            ->assertDontSee('Four steps. One medal.');

        $html = preg_replace('/<footer\b.*?<\/footer>/s', '', $page->getContent());
        $html = preg_replace('/<header\b.*?<\/header>/s', '', $html);
        $html = preg_replace('/\swire:(snapshot|effects)="[^"]*"/', '', $html);
        $this->assertStringNotContainsStringIgnoringCase('medal', strip_tags($html));

        // A signed-in player joins for free, without checkout.
        $user = User::factory()->create();
        $response = $this->actingAs($user)->get(route('challenges.enroll', $challenge));
        $enrollment = Enrollment::query()->whereBelongsTo($user)->sole();

        $response->assertRedirect(route('play', $enrollment));
        $this->assertSame('active', $enrollment->status);

        $order = Order::query()->sole();
        $this->assertSame(['paid', '0.00', 'free'], [$order->status, $order->total_amount, $order->payment_provider]);

        // Solving all twelve puzzles completes it with a sticker and no fulfillment.
        $player = Livewire::actingAs($user)->test(PuzzlePlayer::class, ['enrollment' => $enrollment]);

        foreach ($challenge->puzzles()->orderBy('challenge_puzzle.sequence')->pluck('puzzles.id') as $puzzleId) {
            $player->call('solvePuzzle', $puzzleId);
        }

        $player->assertSet('isComplete', true);

        $this->assertSame('completed', $enrollment->fresh()->status);
        $this->assertSame(1, Sticker::query()->where('challenge_id', $challenge->id)->count());
        $this->assertSame(0, Fulfillment::query()->count());
    }

    public function test_publish_refuses_when_a_price_is_set(): void
    {
        Storage::fake('public');
        $this->assertSame(0, Artisan::call('challenges:install-starter'));
        $challenge = Challenge::query()->sole();

        foreach ([['price_usd' => 9.99, 'price_myr' => 0], ['price_usd' => 0, 'price_myr' => 39.90]] as $prices) {
            $challenge->update($prices);

            $exitCode = Artisan::call('challenges:install-starter', ['--publish' => true]);
            $output = Artisan::output();

            $this->assertSame(1, $exitCode);
            $this->assertStringContainsString('a price is set', $output);
            $this->assertSame('draft', $challenge->fresh()->status);
            $this->assertFalse($challenge->fresh()->isAvailable());
            $this->assertSame(number_format($prices['price_usd'], 2, '.', ''), $challenge->fresh()->price_usd);
            $this->assertSame(number_format($prices['price_myr'], 2, '.', ''), $challenge->fresh()->price_myr);
            $this->assertSame(12, $challenge->puzzles()->count());
        }
    }

    public function test_publish_refuses_when_a_puzzle_is_not_attached(): void
    {
        Storage::fake('public');
        $this->assertSame(0, Artisan::call('challenges:install-starter'));

        $challenge = Challenge::query()->sole();
        $data = $this->dataPuzzles();
        $missing = $data[6]['lichess_id'];
        $challenge->puzzles()->detach($challenge->puzzles()->where('lichess_id', $missing)->value('puzzles.id'));

        $exitCode = Artisan::call('challenges:install-starter', ['--publish' => true]);
        $output = Artisan::output();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('only 11 of 12 puzzles are attached', $output);
        $this->assertStringContainsString($missing, $output);
        $this->assertSame('draft', $challenge->fresh()->status);
        $this->assertSame(11, $challenge->puzzles()->count());
    }

    public function test_publish_refuses_when_the_artwork_is_missing(): void
    {
        Storage::fake('public');
        $this->assertSame(0, Artisan::call('challenges:install-starter'));
        $challenge = Challenge::query()->sole();
        $stickerPath = $challenge->sticker_artwork;
        $posterPath = $challenge->poster_image;

        // Our path cleared by the admin: not restored, so publishing refuses.
        $challenge->update(['sticker_artwork' => null]);
        $exitCode = Artisan::call('challenges:install-starter', ['--publish' => true]);
        $output = Artisan::output();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('sticker_artwork is not set', $output);
        $this->assertSame('draft', $challenge->fresh()->status);

        // Someone else's path whose file is missing is left alone, so publishing refuses.
        $challenge->update([
            'sticker_artwork' => $stickerPath,
            'poster_image' => 'artworks/challenges/posters/someone-elses.png',
        ]);
        $exitCode = Artisan::call('challenges:install-starter', ['--publish' => true]);
        $output = Artisan::output();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('artwork is not in place', $output);
        $this->assertStringContainsString('artworks/challenges/posters/someone-elses.png is missing', $output);
        $this->assertSame('draft', $challenge->fresh()->status);

        // Back on our paths with a missing file: the next run restores it, then publishes.
        $challenge->update(['sticker_artwork' => $stickerPath, 'poster_image' => $posterPath]);
        Storage::disk('public')->delete($stickerPath);

        $exitCode = Artisan::call('challenges:install-starter', ['--publish' => true]);
        $output = Artisan::output();

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('Restored missing artwork', $output);
        $this->assertSame('published', $challenge->fresh()->status);
        Storage::disk('public')->assertExists($stickerPath);
    }

    public function test_a_renamed_challenge_is_found_by_its_puzzles_and_never_duplicated(): void
    {
        Storage::fake('public');
        $this->assertSame(0, Artisan::call('challenges:install-starter'));
        $challenge = Challenge::query()->sole();

        // The admin form rewrites the slug when the name changes.
        $challenge->update(['name' => 'Beginner Checkmates Plus', 'slug' => 'beginner-checkmates-plus']);
        $before = $challenge->fresh()->toArray();

        // Without --publish: found by its 12 puzzles, left alone, no duplicate.
        $buffer = new BufferedOutput;
        $exitCode = Artisan::call('challenges:install-starter', [], $buffer);
        $output = $buffer->fetch();

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('already installed', $output);
        $this->assertStringContainsString('beginner-checkmates-plus', $output);
        $this->assertSame(1, Challenge::query()->count());
        $this->assertSame(12, Puzzle::query()->count());
        $this->assertSame($before, $challenge->fresh()->toArray());
        $this->assertSame('draft', $challenge->fresh()->status);

        // With --publish: publishes that same challenge, still no duplicate.
        $buffer = new BufferedOutput;
        $exitCode = Artisan::call('challenges:install-starter', ['--publish' => true], $buffer);
        $output = $buffer->fetch();

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('Published "Beginner Checkmates Plus"', $output);
        $this->assertSame(1, Challenge::query()->count());
        $this->assertSame(12, $challenge->fresh()->puzzles()->count());

        $fresh = $challenge->fresh();
        $this->assertSame(['published', 'Beginner Checkmates Plus', 'beginner-checkmates-plus'], [$fresh->status, $fresh->name, $fresh->slug]);
    }

    public function test_it_stops_when_more_than_one_challenge_matches(): void
    {
        Storage::fake('public');
        $this->assertSame(0, Artisan::call('challenges:install-starter'));
        $installed = Challenge::query()->sole();
        $installed->update(['slug' => 'beginner-checkmates-renamed']);

        // A second challenge with the original slug: matches by slug.
        $bySlug = Challenge::factory()->create(['name' => 'Copy By Slug', 'slug' => 'beginner-checkmates', 'status' => 'draft']);

        // Another challenge holding all 12 puzzles with its own slug: matches by puzzles.
        $byPuzzles = Challenge::factory()->create(['name' => 'Copy By Puzzles', 'slug' => 'copy-by-puzzles', 'status' => 'draft']);
        $byPuzzles->puzzles()->attach(Puzzle::query()->pluck('id')->all(), ['sequence' => 1]);

        $before = Challenge::query()->orderBy('id')->get()->toArray();

        foreach ([[], ['--publish' => true]] as $options) {
            $buffer = new BufferedOutput;
            $exitCode = Artisan::call('challenges:install-starter', $options, $buffer);
            $output = $buffer->fetch();

            $this->assertSame(1, $exitCode);
            $this->assertStringContainsString('More than one challenge matches', $output);
            $this->assertStringContainsString('#'.$installed->id, $output);
            $this->assertStringContainsString('#'.$bySlug->id, $output);
            $this->assertStringContainsString('#'.$byPuzzles->id, $output);
        }

        $this->assertSame($before, Challenge::query()->orderBy('id')->get()->toArray());
        $this->assertSame('draft', $installed->fresh()->status);
        $this->assertSame(3, Challenge::query()->count());
    }

    public function test_it_restores_a_missing_artwork_file_only_while_the_column_holds_our_path(): void
    {
        Storage::fake('public');
        $this->assertSame(0, Artisan::call('challenges:install-starter'));
        $challenge = Challenge::query()->sole();
        $posterPath = $challenge->poster_image;

        // Our path, file missing: restored on the next run.
        Storage::disk('public')->delete($posterPath);
        $buffer = new BufferedOutput;
        $exitCode = Artisan::call('challenges:install-starter', [], $buffer);
        $output = $buffer->fetch();

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('Restored missing artwork', $output);
        Storage::disk('public')->assertExists($posterPath);
        $this->assertSame(
            file_get_contents(resource_path('challenge-art/beginner-checkmates-poster.png')),
            Storage::disk('public')->get($posterPath),
        );
        $this->assertSame($posterPath, $challenge->fresh()->poster_image);

        // Column no longer holds our path: a missing file is not restored for it.
        $challenge->update(['poster_image' => 'artworks/challenges/posters/someone-elses.png']);
        Storage::disk('public')->delete($posterPath);
        $exitCode = Artisan::call('challenges:install-starter', [], new BufferedOutput);

        $this->assertSame(0, $exitCode);
        Storage::disk('public')->assertMissing($posterPath);
        Storage::disk('public')->assertMissing('artworks/challenges/posters/someone-elses.png');
        $this->assertSame('artworks/challenges/posters/someone-elses.png', $challenge->fresh()->poster_image);

        // sticker_artwork still holds our path, so its missing file is restored;
        // the poster is not put back at our old path while the column points elsewhere.
        Storage::disk('public')->delete($challenge->fresh()->sticker_artwork);
        Artisan::call('challenges:install-starter', [], new BufferedOutput);

        Storage::disk('public')->assertExists($challenge->fresh()->sticker_artwork);
        Storage::disk('public')->assertMissing('artworks/challenges/posters/someone-elses.png');
        Storage::disk('public')->assertMissing('artworks/challenges/posters/beginner-checkmates-poster.png');
    }

    public function test_it_fails_with_nothing_created_when_artwork_cannot_be_written(): void
    {
        $stickerPath = 'artworks/stickers/beginner-checkmates-sticker.png';
        $posterPath = 'artworks/challenges/posters/beginner-checkmates-poster.png';

        $disk = Mockery::mock();
        $disk->shouldReceive('put')->once()->with($stickerPath, Mockery::type('string'))->andReturn(true);
        $disk->shouldReceive('put')->once()->with($posterPath, Mockery::type('string'))->andReturn(false);
        $disk->shouldReceive('delete')->once()->with($stickerPath)->andReturn(true);
        $disk->shouldReceive('delete')->once()->with($posterPath)->andReturn(true);
        Storage::shouldReceive('disk')->with('public')->andReturn($disk);

        $buffer = new BufferedOutput;
        $exitCode = Artisan::call('challenges:install-starter', [], $buffer);
        $output = $buffer->fetch();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('Could not write artwork to the public disk at '.$posterPath, $output);
        $this->assertStringContainsString('Nothing was created', $output);
        $this->assertSame(0, Challenge::query()->count());
        $this->assertSame(0, Puzzle::query()->count());
    }

    public function test_it_aborts_without_changing_anything_when_a_pool_puzzle_mismatches(): void
    {
        Storage::fake('public');
        $data = $this->dataPuzzles();
        $first = $data[0];

        $existing = Puzzle::query()->create([
            'lichess_id' => $first['lichess_id'],
            'fen' => '8/8/8/8/8/8/8/8 w - - 0 1',
            'moves' => $first['moves'],
            'rating' => $first['rating'],
            'rating_deviation' => 0,
            'popularity' => 0,
            'nb_plays' => $first['plays'],
            'themes' => $first['themes'],
            'game_url' => $first['game_url'],
        ]);

        $cases = [
            'fen' => [
                'fen' => '8/8/8/8/8/8/8/8 w - - 0 1',
                'moves' => $first['moves'],
            ],
            'moves' => [
                'fen' => $first['fen'],
                'moves' => [$first['moves'][1], $first['moves'][0]],
            ],
        ];

        foreach ($cases as $expectedField => $attributes) {
            $existing->update($attributes);

            $buffer = new BufferedOutput;
            $exitCode = Artisan::call('challenges:install-starter', [], $buffer);
            $output = $buffer->fetch();

            $this->assertSame(1, $exitCode, $expectedField);
            $this->assertStringContainsString('does not match the starter data', $output);
            $this->assertStringContainsString('different: '.$expectedField, $output);
            $this->assertStringContainsString('Nothing was created or changed', $output);
            $this->assertSame(0, Challenge::query()->count(), $expectedField);
            $this->assertSame(1, Puzzle::query()->count(), $expectedField);
            $this->assertSame([], Storage::disk('public')->allFiles(), $expectedField);
        }

        // The stored row was never overwritten by the refused runs.
        $this->assertSame($cases['moves']['moves'], $existing->fresh()->moves);
    }

    public function test_the_exact_puzzle_comparison_catches_a_case_difference_in_lichess_id(): void
    {
        $first = $this->dataPuzzles()[0];
        $inspector = new class extends InstallStarterChallenge
        {
            /**
             * @param  array<string, mixed>  $data
             * @return array<int, string>
             */
            public function differences(Puzzle $puzzle, array $data): array
            {
                return $this->puzzleDifferences($puzzle, $data);
            }
        };

        $puzzle = new Puzzle([
            'lichess_id' => strtoupper($first['lichess_id']),
            'fen' => $first['fen'],
            'moves' => $first['moves'],
        ]);

        $this->assertSame(['lichess_id'], $inspector->differences($puzzle, $first));

        $puzzle->lichess_id = $first['lichess_id'];
        $this->assertSame([], $inspector->differences($puzzle, $first));
    }

    public function test_a_renamed_challenge_with_a_changed_puzzle_list_is_still_found_by_its_artwork(): void
    {
        Storage::fake('public');
        $this->assertSame(0, Artisan::call('challenges:install-starter'));
        $challenge = Challenge::query()->sole();

        // Renamed, sticker column cleared (only our poster path is left), and one puzzle
        // swapped for a different one: no slug match and not all 12 puzzles.
        $challenge->update([
            'name' => 'Beginner Checkmates Plus',
            'slug' => 'beginner-checkmates-plus',
            'sticker_artwork' => null,
        ]);
        $data = $this->dataPuzzles();
        $swapped = $data[5]['lichess_id'];
        $challenge->puzzles()->detach($challenge->puzzles()->where('lichess_id', $swapped)->value('puzzles.id'));
        $replacement = Puzzle::factory()->create();
        $challenge->puzzles()->attach($replacement->id, ['sequence' => 13]);

        $before = $challenge->fresh()->toArray();
        $pivotBefore = $challenge->puzzles()->orderBy('puzzles.id')->pluck('challenge_puzzle.sequence', 'puzzles.id')->all();

        // Without --publish: found by its artwork paths, left alone, no duplicate.
        $buffer = new BufferedOutput;
        $exitCode = Artisan::call('challenges:install-starter', [], $buffer);
        $output = $buffer->fetch();

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('already installed', $output);
        $this->assertSame(1, Challenge::query()->count());
        $this->assertSame($before, $challenge->fresh()->toArray());
        $this->assertSame($pivotBefore, $challenge->puzzles()->orderBy('puzzles.id')->pluck('challenge_puzzle.sequence', 'puzzles.id')->all());

        // With --publish: never creates a second challenge; refuses because one of the 12 is missing.
        $buffer = new BufferedOutput;
        $exitCode = Artisan::call('challenges:install-starter', ['--publish' => true], $buffer);
        $output = $buffer->fetch();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('only 11 of 12 puzzles are attached', $output);
        $this->assertStringContainsString($swapped, $output);
        $this->assertSame(1, Challenge::query()->count());
        $this->assertSame('draft', $challenge->fresh()->status);
        $this->assertSame($before, $challenge->fresh()->toArray());
    }

    public function test_it_stops_when_an_unmatched_challenge_holds_six_or_more_of_the_puzzles(): void
    {
        Storage::fake('public');
        $data = $this->dataPuzzles();
        $puzzleIds = [];

        foreach ($data as $row) {
            $puzzleIds[] = Puzzle::query()->create([
                'lichess_id' => $row['lichess_id'],
                'fen' => $row['fen'],
                'moves' => $row['moves'],
                'rating' => $row['rating'],
                'rating_deviation' => 0,
                'popularity' => 0,
                'nb_plays' => $row['plays'],
                'themes' => $row['themes'],
                'game_url' => $row['game_url'],
            ])->id;
        }

        $partial = Challenge::factory()->create(['name' => 'My Half Copy', 'slug' => 'my-half-copy', 'status' => 'draft']);
        $partial->puzzles()->attach(array_slice($puzzleIds, 0, 7), ['sequence' => 1]);

        $before = Challenge::query()->orderBy('id')->get()->toArray();

        foreach ([[], ['--publish' => true]] as $options) {
            $buffer = new BufferedOutput;
            $exitCode = Artisan::call('challenges:install-starter', $options, $buffer);
            $output = $buffer->fetch();

            $this->assertSame(1, $exitCode);
            $this->assertStringContainsString('No challenge matched by slug, artwork or all 12 puzzles', $output);
            $this->assertStringContainsString("#{$partial->id} \"My Half Copy\" (my-half-copy) has 7 of 12 puzzles", $output);
            $this->assertStringContainsString('Nothing was changed', $output);
        }

        $this->assertSame($before, Challenge::query()->orderBy('id')->get()->toArray());
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame('draft', $partial->fresh()->status);

        // Five of the twelve is not a partial copy, so installing goes ahead.
        $partial->puzzles()->detach(array_slice($puzzleIds, 5, 2));
        $exitCode = Artisan::call('challenges:install-starter', [], new BufferedOutput);

        $this->assertSame(0, $exitCode);
        $this->assertSame(2, Challenge::query()->count());
        $this->assertSame(12, Challenge::query()->where('slug', 'beginner-checkmates')->sole()->puzzles()->count());
    }

    public function test_a_truncated_artwork_file_is_restored_and_publish_refuses_if_the_restore_fails(): void
    {
        Storage::fake('public');
        $this->assertSame(0, Artisan::call('challenges:install-starter'));
        $challenge = Challenge::query()->sole();
        $posterPath = $challenge->poster_image;

        // A file of the right name but wrong size at our own path is treated as missing and restored.
        Storage::disk('public')->put($posterPath, 'truncated');

        $buffer = new BufferedOutput;
        $exitCode = Artisan::call('challenges:install-starter', ['--publish' => true], $buffer);
        $output = $buffer->fetch();

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('Restored missing artwork', $output);
        $this->assertSame(filesize(resource_path('challenge-art/beginner-checkmates-poster.png')), Storage::disk('public')->size($posterPath));
        $this->assertSame('published', $challenge->fresh()->status);

        // When the restore write fails, nothing is published.
        $challenge->refresh()->update(['status' => 'draft']);
        $disk = Mockery::mock();
        $disk->shouldReceive('exists')->with($challenge->sticker_artwork)->andReturn(true);
        $disk->shouldReceive('size')->with($challenge->sticker_artwork)->andReturn(filesize(resource_path('challenge-art/beginner-checkmates-sticker.png')));
        $disk->shouldReceive('exists')->with($posterPath)->andReturn(true);
        $disk->shouldReceive('size')->with($posterPath)->andReturn(9);
        $disk->shouldReceive('put')->with($posterPath, Mockery::type('string'))->andReturn(false);
        $disk->shouldReceive('delete')->with($posterPath)->andReturn(true);
        Storage::shouldReceive('disk')->with('public')->andReturn($disk);

        $buffer = new BufferedOutput;
        $exitCode = Artisan::call('challenges:install-starter', ['--publish' => true], $buffer);
        $output = $buffer->fetch();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('Could not restore artwork', $output);
        $this->assertSame('draft', $challenge->fresh()->status);
    }

    public function test_it_refuses_to_run_as_root_and_prints_the_runuser_command(): void
    {
        Storage::fake('public');
        $this->fakeCommandRootCheck(true);

        $buffer = new BufferedOutput;
        $exitCode = Artisan::call('challenges:install-starter', [], $buffer);
        $output = $buffer->fetch();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('Refusing to run as root', $output);
        $this->assertStringContainsString('runuser -u www-data -- php artisan challenges:install-starter', $output);
        $this->assertStringNotContainsString('challenges:install-starter --publish', $output);

        $buffer = new BufferedOutput;
        $exitCode = Artisan::call('challenges:install-starter', ['--publish' => true], $buffer);
        $output = $buffer->fetch();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('runuser -u www-data -- php artisan challenges:install-starter --publish', $output);
        $this->assertSame(0, Challenge::query()->count());
        $this->assertSame(0, Puzzle::query()->count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_publishing_an_already_published_challenge_changes_nothing(): void
    {
        Storage::fake('public');
        $this->assertSame(0, Artisan::call('challenges:install-starter', ['--publish' => true]));
        $challenge = Challenge::query()->sole();
        $before = $challenge->fresh()->toArray();

        $exitCode = Artisan::call('challenges:install-starter', ['--publish' => true]);
        $output = Artisan::output();

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('already published', $output);
        $this->assertSame($before, $challenge->fresh()->toArray());
    }
}
