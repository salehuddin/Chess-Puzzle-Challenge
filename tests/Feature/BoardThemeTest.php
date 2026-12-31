<?php

namespace Tests\Feature;

use App\Models\Challenge;
use App\Models\Enrollment;
use App\Models\Puzzle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BoardThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_picker_and_credits_render_on_the_home_page(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertPicker($html);
        $this->assertCredits($html);
        $this->assertCreditSurvivesMorph($html);
        $this->assertThemeLoadErrorNotice($html);
    }

    public function test_the_picker_and_credits_render_on_the_play_screen(): void
    {
        $user = User::factory()->create();
        $challenge = Challenge::factory()->create();
        $puzzle = Puzzle::factory()->create();
        $challenge->puzzles()->attach($puzzle, ['sequence' => 1]);
        $enrollment = Enrollment::create([
            'user_id' => $user->id,
            'challenge_id' => $challenge->id,
            'status' => 'active',
            'activated_at' => now(),
        ]);

        $html = $this->actingAs($user)->get(route('play', $enrollment))->assertOk()->getContent();

        $this->assertPicker($html);
        $this->assertCredits($html);
        $this->assertCreditSurvivesMorph($html);
        $this->assertThemeLoadErrorNotice($html);
        // The picker sits in the side column, after the action buttons.
        $this->assertGreaterThan(strpos($html, 'Type a move'), strpos($html, 'data-board-theme-picker'));
    }

    public function test_the_credit_line_is_ignored_by_livewire_morphs(): void
    {
        // After a solve Livewire re-renders the component. Without wire:ignore on this
        // exact paragraph, the morph restores the server's Classic credit over the
        // client-side Wood/Ocean credit while that piece set is still on the board.
        $play = $this->actingAs($this->player())->get(route('play', $this->enrollment()))->assertOk()->getContent();

        $this->assertCredits($play);
        $this->assertCreditSurvivesMorph($play);
        $this->assertMatchesRegularExpression('/<p\b[^>]*\bdata-board-theme-credit\b[^>]*\bwire:ignore\b[^>]*>\s*Chess pieces: <span data-credit-name>/', $play);
        $this->assertMatchesRegularExpression('/<div\b[^>]*\bdata-board-theme-error\b[^>]*\bwire:ignore\b[^>]*>/', $play);

        $home = $this->get('/')->assertOk()->getContent();
        $this->assertCreditSurvivesMorph($home);
    }

    public function test_the_picker_is_a_native_radio_group_hidden_until_javascript_runs(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<details data-board-theme-picker hidden/', $html);
        $this->assertStringContainsString('<fieldset', $html);
        $this->assertMatchesRegularExpression('/<legend[^>]*>Board theme<\/legend>/', $html);
        $this->assertSame(3, preg_match_all('/<input type="radio" name="board-theme"/', $html));
        foreach (['classic' => 'Classic', 'wood' => 'Wood', 'ocean' => 'Ocean'] as $key => $label) {
            $this->assertStringContainsString('name="board-theme" value="'.$key.'"', $html);
            $this->assertStringContainsString('data-theme-piece="'.$key.'"', $html);
            $this->assertMatchesRegularExpression('/<span class="min-w-0 flex-1[^"]*">'.$label.'<\/span>/', $html);
        }
        // The closed disclosure keeps the board size on small screens.
        $this->assertStringContainsString('Board theme: <span data-theme-current>Classic</span>', $html);
    }

    public function test_the_notices_name_all_three_piece_sets_with_their_licences(): void
    {
        $notices = file_get_contents(public_path('third-party-notices.txt'));

        foreach ([
            'Cburnett', 'Rfc1394', 'CC BY-SA 3.0',
            'Maurizio Monge', 'MIT License', 'Permission is hereby granted, free of charge',
            'Alexis Luengas', 'Apache License', 'Version 2.0', 'Modified',
        ] as $expected) {
            $this->assertStringContainsString($expected, $notices);
        }
        $this->assertStringNotContainsString('Staunty', $notices);
    }

    public function test_the_full_apache_licence_is_available_and_linked_from_the_notices(): void
    {
        $phrase = 'TERMS AND CONDITIONS FOR USE, REPRODUCTION, AND DISTRIBUTION';
        $notices = file_get_contents(public_path('third-party-notices.txt'));
        $licence = public_path('licenses/apache-2.0.txt');

        $this->assertFileExists($licence);
        $text = file_get_contents($licence);

        $this->assertStringContainsString('Apache License', $text);
        $this->assertStringContainsString('Version 2.0, January 2004', $text);
        $this->assertStringContainsString($phrase, $text);
        $this->assertStringContainsString('limitations under the License', $text);

        // Apache 2.0 section 4(a): recipients get a copy of the licence with the notices.
        $this->assertStringContainsString($phrase, $notices);
        $this->assertStringContainsString('licenses/apache-2.0.txt', $notices);
        $this->assertStringContainsString('Chess pieces — Ocean ("chessnut")', $notices);
    }

    public function test_the_privacy_page_mentions_the_board_theme_in_both_languages(): void
    {
        $privacy = file_get_contents(resource_path('views/legal/privacy.blade.php'));

        $this->assertStringContainsString('your choice of board theme', $privacy);
        $this->assertStringContainsString('pilihan tema papan', $privacy);
    }

    private function assertPicker(string $html): void
    {
        $this->assertStringContainsString('wire:ignore', $html);
        $this->assertStringContainsString('data-board-theme-picker', $html);
        $this->assertMatchesRegularExpression('/<details data-board-theme-picker hidden/', $html);
        $this->assertStringContainsString('<fieldset', $html);
        $this->assertMatchesRegularExpression('/<legend[^>]*>Board theme<\/legend>/', $html);
        $this->assertSame(3, preg_match_all('/<input type="radio" name="board-theme"/', $html));

        foreach (['classic' => 'Classic', 'wood' => 'Wood', 'ocean' => 'Ocean'] as $key => $label) {
            $this->assertStringContainsString('name="board-theme" value="'.$key.'"', $html);
            $this->assertStringContainsString('data-theme-piece="'.$key.'"', $html);
            $this->assertMatchesRegularExpression('/<span class="min-w-0 flex-1[^"]*">'.$label.'<\/span>/', $html);
        }
        // Swatches use the same square colours as the boards.
        foreach (['#ececea', '#a3a3a0', '#ecd9b9', '#ae7d55', '#dfe7f0', '#5f7f9f'] as $colour) {
            $this->assertStringContainsString($colour, $html);
        }
    }

    private function assertCredits(string $html): void
    {
        $this->assertStringContainsString('data-board-theme-credit', $html);
        $this->assertStringContainsString('data-credit-name>Cburnett and Rfc1394</span>', $html);
        $this->assertStringContainsString('data-credit-license', $html);
        $this->assertStringContainsString('CC BY-SA 3.0', $html);
        $this->assertStringContainsString('third-party-notices.txt', $html);
    }

    private function assertCreditSurvivesMorph(string $html): void
    {
        // wire:ignore must be on the credit paragraph itself, in either attribute order.
        $this->assertMatchesRegularExpression(
            '/<p\b(?=[^>]*\bdata-board-theme-credit\b)(?=[^>]*\bwire:ignore\b)[^>]*>/',
            $html,
        );
    }

    private function assertThemeLoadErrorNotice(string $html): void
    {
        $this->assertMatchesRegularExpression(
            '/<div\b(?=[^>]*\bdata-board-theme-error\b)(?=[^>]*\bhidden\b)(?=[^>]*\brole="alert")[^>]*>/',
            $html,
        );
        $this->assertStringContainsString("The chess pieces couldn't load. Check your connection, then try again.", $html);
        $this->assertMatchesRegularExpression('/<button\b[^>]*\bdata-board-theme-retry\b[^>]*>Try again<\/button>/', $html);
    }

    private function player(): User
    {
        return User::factory()->create();
    }

    private function enrollment(): Enrollment
    {
        $challenge = Challenge::factory()->create();
        $puzzle = Puzzle::factory()->create();
        $challenge->puzzles()->attach($puzzle, ['sequence' => 1]);

        $user = User::query()->latest('id')->firstOrFail();

        return Enrollment::create([
            'user_id' => $user->id,
            'challenge_id' => $challenge->id,
            'status' => 'active',
            'activated_at' => now(),
        ]);
    }
}
