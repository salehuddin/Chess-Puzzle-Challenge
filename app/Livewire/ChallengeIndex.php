<?php

namespace App\Livewire;

use App\Models\Bundle;
use App\Models\Challenge;
use App\Models\Enrollment;
use Illuminate\Support\Collection;
use Livewire\Component;

class ChallengeIndex extends Component
{
    public string $filter = 'all';

    public function render()
    {
        $challengesQuery = Challenge::available()->freeFirstWhilePaymentsClosed()->withCount('puzzles');

        if ($this->filter !== 'all') {
            $challengesQuery->where('name', 'like', "%{$this->filter}%");
        }

        $challenges = $challengesQuery->get();
        $bundles = Bundle::available()->with('challenges')->get();

        $enrollmentStatuses = $this->loadEnrollmentStatuses(
            $challenges->pluck('id')->merge($bundles->flatMap->challenges->pluck('id'))->unique()
        );

        // Staff keep the enroll buttons, to test.
        $isStaff = auth()->user()?->isStaff() ?? false;
        $anyComingSoon = ! $isStaff
            && ($challenges->contains->isComingSoon() || $bundles->contains->isComingSoon());

        return view('livewire.challenge-index', [
            'isStaff' => $isStaff,
            'anyComingSoon' => $anyComingSoon,
            'freeChallenge' => $anyComingSoon ? Challenge::firstFreeAvailable(auth()->user()) : null,
            'challenges' => $challenges,
            'bundles' => $bundles,
            'enrollmentStatuses' => $enrollmentStatuses,
        ])->layout('layouts.marketing');
    }

    /**
     * @param  Collection<int, int>  $challengeIds
     * @return array<int, string>
     */
    private function loadEnrollmentStatuses(Collection $challengeIds): array
    {
        $user = auth()->user();

        if (! $user || $challengeIds->isEmpty()) {
            return [];
        }

        return Enrollment::query()
            ->whereBelongsTo($user)
            ->whereIn('challenge_id', $challengeIds->all())
            ->with(['orderItem.order:id,status,total_amount'])
            ->get()
            // An unpaid 0 order for a free challenge counts as not enrolled yet.
            ->reject(fn (Enrollment $enrollment) => $enrollment->orderItem?->order?->unpaidFreeChallenge() !== null)
            ->mapWithKeys(function (Enrollment $enrollment): array {
                $orderStatus = $enrollment->orderItem?->order?->status ?? 'pending';

                $status = match (true) {
                    $orderStatus === 'pending' => 'pending',
                    in_array($enrollment->status, ['completed'], true) => 'completed',
                    default => 'active',
                };

                return [$enrollment->challenge_id => $status];
            })
            ->all();
    }
}
