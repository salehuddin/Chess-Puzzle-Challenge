<?php

namespace App\Http\Controllers;

use App\Models\Challenge;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\User;
use App\Services\CommerceHierarchyService;
use App\Services\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChallengeEnrollmentController extends Controller
{
    public function __invoke(Request $request, Challenge $challenge): RedirectResponse
    {
        $user = $request->user();

        if (! $user) {
            abort_unless($challenge->isAvailable(), 404);

            if ($challenge->puzzles()->doesntExist()) {
                return $this->refuseEmpty();
            }

            // Nobody signs up for something they cannot buy.
            if ($challenge->isComingSoon()) {
                return $this->refuseComingSoon($challenge);
            }

            return redirect()->route('register', [
                'redirect_to' => route('challenges.enroll', $challenge, absolute: false),
            ]);
        }

        $existing = Enrollment::query()
            ->whereBelongsTo($user)
            ->where('challenge_id', $challenge->id)
            ->first();

        // Staff may enroll in a challenge that is not public yet, to test it.
        $mayEnroll = $challenge->isAvailable() || $user->isStaff();

        // No order is made for a challenge with nothing to play, for anyone.
        if ($challenge->puzzles()->doesntExist()) {
            if ($existing) {
                return $this->redirectToEnrollment($existing);
            }

            abort_unless($mayEnroll, 404);

            return $this->refuseEmpty();
        }

        // Free or paid is decided here, from the challenge's own prices.
        if ($challenge->isFree() && $mayEnroll) {
            return $this->unlockFree($user, $challenge);
        }

        if ($existing) {
            return $this->redirectToEnrollment($existing);
        }

        abort_unless($mayEnroll, 404);

        // No new order while nobody can pay. Staff still enroll, to test.
        if (! $user->isStaff() && $challenge->isComingSoon()) {
            return $this->refuseComingSoon($challenge);
        }

        $orderStatus = $user->isAdmin() ? 'paid' : 'pending';

        $order = null;

        DB::transaction(function () use ($user, $challenge, $orderStatus, &$order) {
            $order = Order::create([
                'user_id' => $user->id,
                'status' => $orderStatus,
                'currency' => 'USD',
                'subtotal_amount' => (float) ($challenge->price_usd ?? 0),
                'total_amount' => (float) ($challenge->price_usd ?? 0),
            ]);

            app(CommerceHierarchyService::class)->syncFromSelections($order, [
                ['item_type' => 'challenge', 'item_id' => $challenge->id],
            ]);
        });

        if ($user->isAdmin()) {
            $enrollment = Enrollment::query()
                ->whereBelongsTo($user)
                ->where('challenge_id', $challenge->id)
                ->first();

            if ($enrollment) {
                return redirect()->route('play', $enrollment);
            }
        }

        if (Settings::isPaymentSandbox() && $order && $order->status === 'pending') {
            return redirect()->route('checkout.show', $order)
                ->with('status', 'Please complete the sandbox payment to unlock your challenge.');
        }

        return redirect()->route('dashboard')
            ->with('status', 'Your order has been saved, but online payment is not open yet.');
    }

    /**
     * A free challenge unlocks at once, with a paid order of 0 for the admin history.
     * An unpaid 0 order left over from an earlier attempt is completed instead.
     */
    private function unlockFree(User $user, Challenge $challenge): RedirectResponse
    {
        [$enrollment, $unlocked] = DB::transaction(function () use ($user, $challenge): array {
            // Serialises double clicks and second tabs of the same player.
            User::query()->lockForUpdate()->findOrFail($user->id);

            $find = fn (): ?Enrollment => Enrollment::query()
                ->with('orderItem')
                ->whereBelongsTo($user)
                ->where('challenge_id', $challenge->id)
                ->first();

            $enrollment = $find();

            $leftover = $user->orders()
                ->where('status', 'pending')
                ->where('total_amount', 0)
                ->with('items')
                ->latest('id')
                ->get()
                ->first(fn (Order $order) => $order->unpaidFreeChallenge()?->is($challenge)
                    && (! $enrollment || $enrollment->orderItem?->order_id === $order->id));

            if ($enrollment && ! $leftover) {
                return [$enrollment, false];
            }

            $order = $leftover ?? new Order([
                'user_id' => $user->id,
                'currency' => 'USD',
                'subtotal_amount' => 0,
                'total_amount' => 0,
            ]);

            $order->fill(['status' => 'paid', 'payment_provider' => 'free', 'paid_at' => now()])->save();

            $commerce = app(CommerceHierarchyService::class);

            $leftover
                ? $commerce->syncFromOrder($order)
                : $commerce->syncFromSelection($order, 'challenge', $challenge->id);

            return [$find(), true];
        });

        if (! $unlocked) {
            return $this->redirectToEnrollment($enrollment);
        }

        return redirect()->route('play', $enrollment)->with('status', "You're in. Good luck!");
    }

    private function refuseEmpty(): RedirectResponse
    {
        return redirect()->route('challenges.index')
            ->with('status', "Sorry, that challenge has no puzzles yet, so you can't enroll. Please check back soon.");
    }

    private function refuseComingSoon(Challenge $challenge): RedirectResponse
    {
        return redirect()->route('challenges.show', $challenge)
            ->with('status', "This challenge isn't open yet.");
    }

    private function redirectToEnrollment(Enrollment $enrollment): RedirectResponse
    {
        return $enrollment->status === 'active'
            ? redirect()->route('play', $enrollment)
            : redirect()->route('enrollments.show', $enrollment);
    }
}
