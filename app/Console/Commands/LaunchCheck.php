<?php

namespace App\Console\Commands;

use App\Models\Bundle;
use App\Models\Challenge;
use App\Models\Enrollment;
use App\Models\Puzzle;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Read-only: lists data worth a look before going live. Prints ids and
 * challenge names only, never anything about a player.
 */
class LaunchCheck extends Command
{
    protected $signature = 'challenges:launch-check';

    protected $description = 'List challenge, bundle, enrollment and puzzle data to check before launch. Changes nothing.';

    public function handle(): int
    {
        $public = Challenge::available()->withCount('puzzles')->orderBy('id')->get();

        $this->section(
            'Public challenges that are free',
            $public->filter->isFree()->map(fn (Challenge $challenge) => $this->label($challenge)),
        );

        $this->section(
            'Challenges switched on but still in draft',
            Challenge::active()->where('status', 'draft')->orderBy('id')->get()
                ->map(fn (Challenge $challenge) => $this->label($challenge)),
        );

        $hidden = fn (Builder $challenges) => $challenges->whereNot(fn (Builder $challenge) => $challenge->available());

        $this->section(
            'Bundles hidden because a challenge in them is hidden',
            Bundle::active()->whereHas('challenges', $hidden)->with('challenges')->orderBy('id')->get()
                ->map(fn (Bundle $bundle) => "Bundle #{$bundle->id}: ".$bundle->challenges
                    ->reject->isAvailable()
                    ->map(fn (Challenge $challenge) => $this->label($challenge))
                    ->implode(', ')),
        );

        $enrollments = Enrollment::query()->with(['challenge', 'orderItem.order', 'fulfillment'])->orderBy('id')->get();

        $this->section(
            'Completed enrollments on priced challenges with no fulfillment',
            $this->enrollmentLines($enrollments->filter(fn (Enrollment $enrollment) => $enrollment->status === 'completed'
                && $enrollment->challenge->awardsMedal()
                && $enrollment->fulfillment === null)),
        );

        $this->section(
            'Active enrollments on free challenges',
            $this->enrollmentLines($enrollments->filter(fn (Enrollment $enrollment) => $enrollment->status === 'active'
                && $enrollment->challenge->isFree())),
        );

        $this->section(
            "Enrollments whose order isn't paid",
            $enrollments->filter(fn (Enrollment $enrollment) => $enrollment->lockedReason() !== null)
                ->map(fn (Enrollment $enrollment) => "Enrollment #{$enrollment->id}, order #{$enrollment->orderItem->order->id} ({$enrollment->orderItem->order->status}): ".$this->label($enrollment->challenge)),
        );

        $this->section(
            'Public challenges with no puzzles',
            $public->where('puzzles_count', 0)->map(fn (Challenge $challenge) => $this->label($challenge)),
        );

        $this->section(
            'Puzzles in public challenges with a bad position or move list',
            $public->load('puzzles')->flatMap(fn (Challenge $challenge) => $challenge->puzzles
                ->map(fn (Puzzle $puzzle) => ($problem = $this->puzzleProblem($puzzle))
                    ? "Puzzle #{$puzzle->id} ({$problem}) in ".$this->label($challenge)
                    : null)
                ->filter()),
        );

        $this->line('');
        $this->line('Nothing was changed. Move legality was not checked, only the format.');

        return self::SUCCESS;
    }

    /**
     * @param  Collection<int, string>  $lines
     */
    private function section(string $title, Collection $lines): void
    {
        $this->line('');
        $this->line("{$title}: {$lines->count()}");

        foreach ($lines as $line) {
            $this->line("  - {$line}");
        }
    }

    /**
     * @param  Collection<int, Enrollment>  $enrollments
     * @return Collection<int, string>
     */
    private function enrollmentLines(Collection $enrollments): Collection
    {
        return $enrollments->map(fn (Enrollment $enrollment) => "Enrollment #{$enrollment->id}: ".$this->label($enrollment->challenge));
    }

    private function label(Challenge $challenge): string
    {
        return "#{$challenge->id} {$challenge->name}";
    }

    private function puzzleProblem(Puzzle $puzzle): ?string
    {
        $problems = array_keys(array_filter([
            'bad FEN' => ! $this->isFen((string) $puzzle->fen),
            'bad move list' => ! $this->isMoveList($puzzle->moves),
        ]));

        return $problems === [] ? null : implode(', ', $problems);
    }

    private function isFen(string $fen): bool
    {
        if (! preg_match('/^([pnbrqkPNBRQK1-8\/]+) [wb] (-|[KQkq]{1,4}) (-|[a-h][36]) \d+ \d+$/D', $fen, $matches)) {
            return false;
        }

        $ranks = explode('/', $matches[1]);

        foreach ($ranks as $rank) {
            $squares = array_sum(array_map(fn (string $char) => ctype_digit($char) ? (int) $char : 1, str_split($rank)));

            if ($rank === '' || $squares !== 8) {
                return false;
            }
        }

        return count($ranks) === 8 && substr_count($matches[1], 'K') === 1 && substr_count($matches[1], 'k') === 1;
    }

    /**
     * The first move is the opponent's, so a playable puzzle needs at least two.
     */
    private function isMoveList(mixed $moves): bool
    {
        if (! is_array($moves) || count($moves) < 2) {
            return false;
        }

        foreach ($moves as $move) {
            if (! is_string($move) || ! preg_match('/^[a-h][1-8][a-h][1-8][qrbn]?$/D', $move)) {
                return false;
            }
        }

        return true;
    }
}
