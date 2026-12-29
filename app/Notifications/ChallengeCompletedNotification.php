<?php

namespace App\Notifications;

use App\Models\Enrollment;

class ChallengeCompletedNotification extends LifecycleNotification
{
    public function __construct(Enrollment $enrollment)
    {
        $name = $enrollment->challenge->name;
        $earnsMedal = $enrollment->earnsMedal();
        $next = $earnsMedal ? 'You can now request your medal and leave a review.' : 'You can now leave a review.';

        $data = [
            'title' => 'Challenge complete!',
            'body' => "Congratulations, you completed {$name}. Your sticker is unlocked. {$next}",
            'icon' => 'heroicon-o-trophy',
            'color' => 'success',
            'url' => route('enrollments.show', $enrollment),
            'replacements' => [
                '{{user_name}}' => $enrollment->user->name,
                '{{challenge_name}}' => $name,
                '{{fulfillment_status}}' => 'pending',
            ],
        ];

        if (! $earnsMedal) {
            $data['button_text'] = 'View your sticker';
        }

        // The admin-editable completion email talks about the medal, so a
        // sticker-only finish uses the wording above instead.
        parent::__construct($data, 'challenge_completed', $earnsMedal ? 'challenge_completion' : 'challenge_completion_sticker');
    }
}
