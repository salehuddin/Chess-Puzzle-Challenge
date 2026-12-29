<?php

namespace App\Livewire;

use App\Models\Challenge;
use App\Models\Sticker;
use Livewire\Attributes\Layout;
use Livewire\Component;

class HallOfFame extends Component
{
    #[Layout('layouts.app')]
    public function render()
    {
        $earnedAt = Sticker::query()
            ->whereBelongsTo(auth()->user())
            ->whereNotNull('unlocked_at')
            ->get(['challenge_id', 'unlocked_at'])
            ->pluck('unlocked_at', 'challenge_id');

        // A sticker stays in the collection even if its challenge is later retired.
        $challenges = Challenge::query()
            ->where(fn ($query) => $query->where('is_active', true)->orWhereIn('id', $earnedAt->keys()))
            ->orderBy('id')
            ->get()
            ->sortByDesc(fn (Challenge $challenge) => $earnedAt->get($challenge->id)?->getTimestamp() ?? 0)
            ->values();

        return view('livewire.hall-of-fame', [
            'challenges' => $challenges,
            'earnedAt' => $earnedAt,
        ]);
    }
}
