<?php

namespace Tests\Feature;

use App\Models\Bundle;
use App\Models\Challenge;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\Puzzle;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LaunchCheckCommandTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_it_lists_every_finding_without_changing_anything_or_naming_players(): void
    {
        $user = User::factory()->create(['name' => 'Secret Person', 'email' => 'secret@example.test']);

        $free = $this->challenge('Free One', ['price_usd' => 0, 'price_myr' => 0]);
        $draft = $this->challenge('Draft One', ['status' => 'draft']);
        $priced = $this->challenge('Priced One');
        $empty = Challenge::factory()->create(['name' => 'Empty One']);
        $bundle = Bundle::factory()->create();
        $bundle->challenges()->attach($draft, ['sort_order' => 1]);

        $bad = Puzzle::factory()->create(['fen' => '8/8/8/8 w - - 0 1', 'moves' => []]);
        $priced->puzzles()->attach($bad, ['sequence' => 2]);

        $done = Enrollment::create(['user_id' => $user->id, 'challenge_id' => $priced->id, 'status' => 'completed']);
        $playing = Enrollment::create(['user_id' => $user->id, 'challenge_id' => $free->id, 'status' => 'active']);

        $order = Order::factory()->create(['user_id' => $user->id, 'status' => 'refunded']);
        $item = $order->items()->create([
            'item_type' => 'challenge', 'item_id' => $draft->id, 'name_snapshot' => 'x',
            'unit_price' => 1, 'quantity' => 1, 'line_total' => 1,
        ]);
        $refunded = Enrollment::create(['user_id' => $user->id, 'challenge_id' => $draft->id, 'order_item_id' => $item->id, 'status' => 'active']);

        $writes = [];
        DB::listen(function ($query) use (&$writes): void {
            if (! str_starts_with(strtolower($query->sql), 'select')) {
                $writes[] = $query->sql;
            }
        });

        $this->assertSame(0, Artisan::call('challenges:launch-check'));
        $output = Artisan::output();

        foreach ([
            "Public challenges that are free: 1\n  - #{$free->id} Free One",
            "Challenges switched on but still in draft: 1\n  - #{$draft->id} Draft One",
            "Bundles hidden because a challenge in them is hidden: 1\n  - Bundle #{$bundle->id}: #{$draft->id} Draft One",
            "with no fulfillment: 1\n  - Enrollment #{$done->id}: #{$priced->id} Priced One",
            "Active enrollments on free challenges: 1\n  - Enrollment #{$playing->id}: #{$free->id} Free One",
            "order isn't paid: 1\n  - Enrollment #{$refunded->id}, order #{$order->id} (refunded): #{$draft->id} Draft One",
            "Public challenges with no puzzles: 1\n  - #{$empty->id} Empty One",
            "bad position or move list: 1\n  - Puzzle #{$bad->id} (bad FEN, bad move list) in #{$priced->id} Priced One",
        ] as $expected) {
            $this->assertStringContainsString($expected, str_replace("\r\n", "\n", $output));
        }

        $this->assertStringNotContainsString('Secret Person', $output);
        $this->assertStringNotContainsString('secret@example.test', $output);
        $this->assertSame([], $writes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function challenge(string $name, array $attributes = []): Challenge
    {
        $challenge = Challenge::factory()->create($attributes + ['name' => $name]);
        $challenge->puzzles()->attach(Puzzle::factory()->create([
            'fen' => '6k1/5ppp/8/8/8/8/5PPP/3R2K1 b - - 0 1', 'moves' => ['g8h8', 'd1d8'],
        ]), ['sequence' => 1]);

        return $challenge;
    }
}
