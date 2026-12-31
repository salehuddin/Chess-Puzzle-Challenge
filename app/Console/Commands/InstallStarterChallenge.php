<?php

namespace App\Console\Commands;

use App\Models\Challenge;
use App\Models\Puzzle;
use App\Support\NavigationMode;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class InstallStarterChallenge extends Command
{
    /**
     * The command signature.
     *
     * @var string
     */
    protected $signature = 'challenges:install-starter
                            {--publish : Publish the challenge when all 12 puzzles and the artwork are in place}';

    /**
     * The command description.
     *
     * @var string
     */
    protected $description = 'Create the free "Beginner Checkmates" starter challenge with its 12 Lichess puzzles and artwork.';

    private const SLUG = 'beginner-checkmates';

    private const NAME = 'Beginner Checkmates';

    /**
     * Artwork copied to the public disk on first install, keyed by challenge column.
     *
     * @var array<string, string>
     */
    private const ARTWORK = [
        'sticker_artwork' => 'beginner-checkmates-sticker.png',
        'poster_image' => 'beginner-checkmates-poster.png',
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if ($this->isRunningAsRoot()) {
            $this->error('Refusing to run as root: artwork written into storage/app/public would be owned by root, so later admin uploads into those folders could fail.');
            $this->line('Run it as www-data instead:');
            $this->line('runuser -u www-data -- php artisan challenges:install-starter'.($this->option('publish') ? ' --publish' : ''));

            return self::FAILURE;
        }

        $puzzles = $this->loadPuzzles();

        if ($puzzles === null) {
            return self::FAILURE;
        }

        $result = DB::transaction(function () use ($puzzles): array {
            $lichessIds = array_column($puzzles, 'lichess_id');
            $matches = $this->findInstalledChallenges($lichessIds);

            if ($matches->count() > 1) {
                return ['error' => 'More than one challenge matches the starter challenge ('.$matches
                    ->map(fn (Challenge $challenge): string => "#{$challenge->id} \"{$challenge->name}\" ({$challenge->slug})")
                    ->implode(', ').'). Resolve the duplicate in the admin, then run again. Nothing was changed.'];
            }

            if ($matches->count() === 1) {
                $challenge = $matches->first();
                $this->info("Challenge \"{$challenge->name}\" is already installed (#{$challenge->id}, {$challenge->status}, slug {$challenge->slug}); leaving its details and puzzles unchanged.");

                $restoreError = $this->restoreMissingArtwork($challenge);

                return $restoreError === null ? ['challenge' => $challenge] : ['error' => $restoreError];
            }

            $partialError = $this->partialCopyError($lichessIds);

            if ($partialError !== null) {
                return ['error' => $partialError];
            }

            return $this->install($puzzles);
        });

        if (isset($result['error'])) {
            $this->error($result['error']);

            return self::FAILURE;
        }

        if (! $this->option('publish')) {
            return self::SUCCESS;
        }

        return $this->publish($result['challenge'], $puzzles);
    }

    /**
     * True when running as root on Linux (where the posix extension exists).
     */
    protected function isRunningAsRoot(): bool
    {
        return PHP_OS_FAMILY === 'Linux'
            && function_exists('posix_geteuid')
            && posix_geteuid() === 0;
    }

    /**
     * Challenges that are already this one: by slug, by our artwork paths, or by holding all 12 puzzles.
     *
     * @param  array<int, string>  $lichessIds
     * @return Collection<int, Challenge>
     */
    private function findInstalledChallenges(array $lichessIds): Collection
    {
        return Challenge::query()
            ->where(function ($query) use ($lichessIds): void {
                $query->where('slug', self::SLUG)
                    ->orWhere('sticker_artwork', $this->originalArtworkPath('sticker_artwork'))
                    ->orWhere('poster_image', $this->originalArtworkPath('poster_image'))
                    ->orWhereHas('puzzles', fn ($puzzles) => $puzzles->whereIn('puzzles.lichess_id', $lichessIds), '>=', count($lichessIds));
            })
            ->orderBy('id')
            ->get();
    }

    /**
     * When nothing matched, refuse if an unmatched challenge already holds 6 or more of the 12 puzzles.
     *
     * @param  array<int, string>  $lichessIds
     */
    private function partialCopyError(array $lichessIds): ?string
    {
        $partial = Challenge::query()
            ->whereHas('puzzles', fn ($puzzles) => $puzzles->whereIn('puzzles.lichess_id', $lichessIds), '>=', 6)
            ->orderBy('id')
            ->get();

        if ($partial->isEmpty()) {
            return null;
        }

        return 'No challenge matched by slug, artwork or all 12 puzzles, but '.$partial
            ->map(function (Challenge $challenge) use ($lichessIds): string {
                $count = $challenge->puzzles()->whereIn('puzzles.lichess_id', $lichessIds)->count();

                return "#{$challenge->id} \"{$challenge->name}\" ({$challenge->slug}) has {$count} of ".count($lichessIds).' puzzles';
            })
            ->implode(', ').'. Nothing was changed; fix that challenge in the admin, then run again.';
    }

    /**
     * Plain lookup so the unique index on lichess_id can be used on MySQL, whose
     * default collation ignores case. Callers must compare the returned puzzle's
     * fields exactly.
     */
    private function findPuzzleByLichessId(string $lichessId): ?Puzzle
    {
        return Puzzle::query()
            ->where('lichess_id', $lichessId)
            ->orderBy('id')
            ->first();
    }

    /**
     * Fields where an existing pool puzzle differs exactly from the data file.
     *
     * @param  array<string, mixed>  $data
     * @return array<int, string>
     */
    protected function puzzleDifferences(Puzzle $puzzle, array $data): array
    {
        $differences = [];

        if ($puzzle->lichess_id !== $data['lichess_id']) {
            $differences[] = 'lichess_id';
        }

        if ($puzzle->fen !== $data['fen']) {
            $differences[] = 'fen';
        }

        if ($puzzle->moves !== $data['moves']) {
            $differences[] = 'moves';
        }

        return $differences;
    }

    /**
     * @param  array<int, array<string, mixed>>  $puzzles
     * @return array{challenge?: Challenge, error?: string}
     */
    private function install(array $puzzles): array
    {
        $pool = [];

        foreach ($puzzles as $data) {
            $puzzle = $this->findPuzzleByLichessId($data['lichess_id']);

            if ($puzzle !== null) {
                $differences = $this->puzzleDifferences($puzzle, $data);

                if ($differences !== []) {
                    return ['error' => "Existing puzzle #{$puzzle->id} does not match the starter data for \"{$data['lichess_id']}\" (different: ".implode(', ', $differences).'). Nothing was created or changed.'];
                }
            }

            $pool[] = [$puzzle, $data];
        }

        $artwork = $this->copyArtwork();

        if (isset($artwork['error'])) {
            return ['error' => $artwork['error']];
        }

        $challenge = Challenge::query()->create($this->challengeAttributes($artwork['paths']));
        $this->info('Created draft challenge "'.self::NAME."\" (#{$challenge->id}).");

        $created = 0;
        $reused = 0;

        foreach ($pool as $index => [$puzzle, $data]) {
            if ($puzzle === null) {
                $puzzle = Puzzle::query()->create([
                    'lichess_id' => $data['lichess_id'],
                    'fen' => $data['fen'],
                    'moves' => $data['moves'],
                    'rating' => $data['rating'],
                    'rating_deviation' => 0,
                    'popularity' => 0,
                    'nb_plays' => $data['plays'],
                    'themes' => $data['themes'],
                    'game_url' => $data['game_url'],
                ]);
                $created++;
            } else {
                $reused++;
            }

            $challenge->puzzles()->attach($puzzle->id, ['sequence' => $index + 1]);
        }

        $this->info(sprintf('Attached %d puzzles in order (puzzles created: %d, reused by lichess_id: %d).', count($puzzles), $created, $reused));

        return ['challenge' => $challenge];
    }

    /**
     * @param  array<string, string>  $artworkPaths
     * @return array<string, mixed>
     */
    private function challengeAttributes(array $artworkPaths): array
    {
        return $artworkPaths + [
            'name' => self::NAME,
            'slug' => self::SLUG,
            // Left empty on purpose: the model's created hook fills CHAL-<id>
            // from the real id. The column is NOT NULL, so '' lets the insert through.
            'sku' => '',
            'status' => 'draft',
            'is_active' => true,
            'price_usd' => 0,
            'price_myr' => 0,
            'puzzle_navigation_mode' => NavigationMode::Strict,
            'autosolve_threshold' => 3,
            'description' => 'Twelve real checkmate puzzles from Lichess games: eight mate in one followed by four mate in two, easiest first within each part. Find the winning move, spot the mating patterns and earn a digital sticker when you solve the last one.',
            'meta_title' => 'Beginner Checkmates — Chess Puzzle Challenge',
            'meta_description' => 'Twelve real checkmate puzzles: eight mate in one and four mate in two, easiest first within each part. Solve them all and unlock a digital sticker for your Hall of Fame.',
            'content_blocks' => $this->contentBlocks(),
            'faq' => $this->faqs(),
        ];
    }

    /**
     * @return array{paths?: array<string, string>, error?: string}
     */
    private function copyArtwork(): array
    {
        $paths = [];
        $written = [];

        foreach (self::ARTWORK as $column => $filename) {
            $source = resource_path('challenge-art/'.$filename);

            if (! is_file($source)) {
                $this->warn("Artwork source not found: {$source}");

                continue;
            }

            $path = $this->originalArtworkPath($column);

            if (! Storage::disk('public')->put($path, file_get_contents($source))) {
                foreach ([...$written, $path] as $cleanupPath) {
                    Storage::disk('public')->delete($cleanupPath);
                }

                return ['error' => "Could not write artwork to the public disk at {$path}. Nothing was created; check that storage/app/public is writable by the user running this command."];
            }

            $written[] = $path;
            $paths[$column] = $path;
            $this->info("Copied artwork {$filename} to the public disk at {$path}.");
        }

        return ['paths' => $paths];
    }

    /**
     * On later runs, restore an artwork file only when the column still holds
     * our own path and that file is missing from the public disk.
     */
    private function restoreMissingArtwork(Challenge $challenge): ?string
    {
        $written = [];
        $disk = Storage::disk('public');

        foreach (self::ARTWORK as $column => $filename) {
            $ours = $this->originalArtworkPath($column);

            if ($challenge->{$column} !== $ours) {
                continue;
            }

            $source = resource_path('challenge-art/'.$filename);
            $needsRestore = ! $disk->exists($ours);

            if (! $needsRestore && is_file($source)) {
                $needsRestore = $disk->size($ours) !== filesize($source);
            }

            if (! $needsRestore) {
                continue;
            }

            if (! is_file($source)) {
                $this->warn("Artwork file {$ours} is missing and its source {$source} is not available to restore it.");

                continue;
            }

            if (! $disk->put($ours, file_get_contents($source))) {
                foreach ([...$written, $ours] as $cleanupPath) {
                    $disk->delete($cleanupPath);
                }

                return "Could not restore artwork to the public disk at {$ours}. Nothing was changed; check that storage/app/public is writable by the user running this command.";
            }

            $written[] = $ours;
            $this->info("Restored missing artwork on the public disk at {$ours}.");
        }

        return null;
    }

    private function originalArtworkPath(string $column): string
    {
        return $this->artworkPath($column).'/'.self::ARTWORK[$column];
    }

    /**
     * @param  array<int, array<string, mixed>>  $puzzles
     */
    private function publish(Challenge $challenge, array $puzzles): int
    {
        $challenge->refresh();

        if ((float) $challenge->price_usd !== 0.0 || (float) $challenge->price_myr !== 0.0) {
            $this->error('Not publishing: a price is set on this challenge. Set both prices to 0, then run --publish again.');

            return self::FAILURE;
        }

        $attached = $challenge->puzzles()->pluck('puzzles.lichess_id')->all();
        $missing = array_values(array_diff(array_column($puzzles, 'lichess_id'), $attached));

        if ($missing !== []) {
            $this->error(sprintf(
                'Not publishing: only %d of %d puzzles are attached. Missing: %s.',
                count($puzzles) - count($missing),
                count($puzzles),
                implode(', ', $missing),
            ));

            return self::FAILURE;
        }

        $artProblems = [];
        $disk = Storage::disk('public');

        foreach (array_keys(self::ARTWORK) as $column) {
            $path = $challenge->{$column};

            if (! is_string($path) || trim($path) === '') {
                $artProblems[] = "{$column} is not set";

                continue;
            }

            if (! $disk->exists($path)) {
                $artProblems[] = "{$column} file {$path} is missing from the public disk";

                continue;
            }

            // Only our own path is compared with our source; an admin's upload is never judged by size.
            $source = resource_path('challenge-art/'.self::ARTWORK[$column]);

            if ($path === $this->originalArtworkPath($column) && is_file($source) && $disk->size($path) !== filesize($source)) {
                $artProblems[] = "{$column} file {$path} is incomplete";
            }
        }

        if ($artProblems !== []) {
            $this->error('Not publishing: the artwork is not in place ('.implode('; ', $artProblems).').');

            return self::FAILURE;
        }

        if ($challenge->status === 'published') {
            $this->info($challenge->is_active
                ? 'Challenge is already published and switched on.'
                : 'Challenge is already published but switched off; turn it on in the admin to make it visible.');

            return self::SUCCESS;
        }

        $challenge->update(['status' => 'published']);
        $this->info("Published \"{$challenge->name}\" (#{$challenge->id}).");

        if (! $challenge->is_active) {
            $this->warn('The challenge is switched off, so it stays hidden until you turn it on in the admin.');
        }

        return self::SUCCESS;
    }

    private function artworkPath(string $column): string
    {
        return $column === 'sticker_artwork' ? 'artworks/stickers' : 'artworks/challenges/posters';
    }

    /**
     * @return array<int, array<string, mixed>>|null
     */
    private function loadPuzzles(): ?array
    {
        $path = database_path('data/beginner-checkmates.json');

        if (! is_file($path)) {
            $this->error("Puzzle data file not found: {$path}");

            return null;
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        if (! is_array($decoded) || ! isset($decoded['puzzles']) || ! is_array($decoded['puzzles'])) {
            $this->error("Puzzle data file is not valid JSON: {$path}");

            return null;
        }

        $puzzles = $decoded['puzzles'];

        if (count($puzzles) !== 12) {
            $this->error('Puzzle data file must contain exactly 12 puzzles, found '.count($puzzles).'.');

            return null;
        }

        foreach ($puzzles as $index => $puzzle) {
            if (! $this->isValidPuzzle($puzzle)) {
                $this->error('Puzzle entry '.($index + 1).' in the data file is incomplete or malformed.');

                return null;
            }
        }

        return array_values($puzzles);
    }

    private function isValidPuzzle(mixed $puzzle): bool
    {
        if (! is_array($puzzle)) {
            return false;
        }

        $moves = $puzzle['moves'] ?? null;

        return is_string($puzzle['lichess_id'] ?? null) && $puzzle['lichess_id'] !== ''
            && is_string($puzzle['fen'] ?? null) && $puzzle['fen'] !== ''
            && is_int($puzzle['rating'] ?? null)
            && is_int($puzzle['plays'] ?? null)
            && is_array($puzzle['themes'] ?? null)
            && is_string($puzzle['game_url'] ?? null) && $puzzle['game_url'] !== ''
            && is_array($moves)
            && in_array(count($moves), [2, 4], true)
            && array_filter($moves, fn (mixed $move): bool => ! is_string($move) || preg_match('/^[a-h][1-8][a-h][1-8][qrbn]?$/', $move) !== 1) === [];
    }

    /**
     * Editor.js blocks for the journey section.
     *
     * @return array<string, mixed>
     */
    private function contentBlocks(): array
    {
        return [
            'time' => now()->getTimestampMs(),
            'version' => '2.30.8',
            'blocks' => [
                [
                    'type' => 'header',
                    'data' => ['text' => 'Twelve checkmates, easiest first within each part', 'level' => 2],
                ],
                [
                    'type' => 'paragraph',
                    'data' => ['text' => "Each position comes from a real game played on Lichess. Each puzzle starts with the opponent's move, and your job is to find the checkmate that follows."],
                ],
                [
                    'type' => 'list',
                    'data' => [
                        'style' => 'unordered',
                        'items' => [
                            ['content' => 'Puzzles 1 to 8 are mate in one: one move gives checkmate.', 'items' => []],
                            ['content' => 'Puzzles 9 to 12 are mate in two: find the first move, the opponent replies, then you give checkmate.', 'items' => []],
                            ['content' => 'Some puzzles are White to move and some are Black to move.', 'items' => []],
                        ],
                    ],
                ],
                [
                    'type' => 'header',
                    'data' => ['text' => 'How to play', 'level' => 3],
                ],
                [
                    'type' => 'paragraph',
                    'data' => ['text' => 'Play your move on the board or type it in chess notation. On a mate in one, any legal checkmate is accepted. On a mate in two, only the winning first move works, and the opponent replies straight away.'],
                ],
                [
                    'type' => 'list',
                    'data' => [
                        'style' => 'unordered',
                        'items' => [
                            ['content' => 'Tap Hint once to highlight the piece to move, and again to show where it goes.', 'items' => []],
                            ['content' => 'After three wrong tries you can show the solution. The puzzle then counts as solved with help, so you can keep going.', 'items' => []],
                            ['content' => 'There is no time limit, and your progress is saved to your account as you go.', 'items' => []],
                        ],
                    ],
                ],
                [
                    'type' => 'paragraph',
                    'data' => ['text' => 'Solve all twelve puzzles and the Beginner Checkmates digital sticker unlocks in your Hall of Fame.'],
                ],
            ],
        ];
    }

    /**
     * @return array<int, array{question: string, answer: string}>
     */
    private function faqs(): array
    {
        return [
            [
                'question' => 'What is Beginner Checkmates?',
                'answer' => 'A set of 12 checkmate puzzles taken from real Lichess games. Puzzles 1 to 8 are mate in one and puzzles 9 to 12 are mate in two, easiest first within each part.',
            ],
            [
                'question' => 'Do I need an account?',
                'answer' => 'Yes. Enrolling needs an account so your progress is saved, and you can sign in on any device to continue.',
            ],
            [
                'question' => 'How do I answer a puzzle?',
                'answer' => 'Play your move on the board or type it in chess notation. On a mate in one, any legal checkmate is accepted. On a mate in two, find the right first move; the opponent replies, then you give checkmate.',
            ],
            [
                'question' => 'What if I get stuck on a puzzle?',
                'answer' => 'Tap Hint once to highlight the piece to move, and again to show where it goes. After three wrong tries you can show the solution; the puzzle then counts as solved with help, and you can keep going.',
            ],
            [
                'question' => 'Is there a time limit?',
                'answer' => 'No. There is no clock, and your progress is saved to your account as you go.',
            ],
            [
                'question' => 'What do I earn when I finish?',
                'answer' => 'When you solve the last puzzle, the Beginner Checkmates digital sticker unlocks in your Hall of Fame.',
            ],
        ];
    }
}
