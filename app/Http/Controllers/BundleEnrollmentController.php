<?php

namespace App\Http\Controllers;

use App\Models\Bundle;
use App\Models\Order;
use App\Services\CommerceHierarchyService;
use App\Services\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BundleEnrollmentController extends Controller
{
    public function __invoke(Request $request, Bundle $bundle): RedirectResponse
    {
        $user = $request->user();

        // Staff may still enroll in a hidden bundle, to test it.
        if (! $user?->isStaff() && ! Bundle::available()->whereKey($bundle->id)->exists()) {
            return redirect()->route('challenges.index')
                ->with('status', "Sorry, that bundle isn't available right now.");
        }

        if ($bundle->challenges()->whereDoesntHave('puzzles')->exists()) {
            return redirect()->route('challenges.index')
                ->with('status', "Sorry, that bundle has a challenge with no puzzles yet, so you can't buy it. Please check back soon.");
        }

        // No sign-up and no order while nobody can pay. Staff still enroll, to test.
        if (! $user?->isStaff() && $bundle->isComingSoon()) {
            // No #bundles anchor: it would scroll past the message.
            return redirect()->route('challenges.index')
                ->with('status', "This challenge isn't open yet.");
        }

        if (! $user) {
            return redirect()->route('register', [
                'redirect_to' => route('bundles.enroll', $bundle, absolute: false),
            ]);
        }

        $orderStatus = $user->isAdmin() ? 'paid' : 'pending';
        $totalAmount = (float) ($bundle->price_usd ?? 0);
        $order = null;

        DB::transaction(function () use ($user, $bundle, $orderStatus, $totalAmount, &$order) {
            $order = Order::create([
                'user_id' => $user->id,
                'status' => $orderStatus,
                'currency' => 'USD',
                'subtotal_amount' => $totalAmount,
                'total_amount' => $totalAmount,
            ]);

            app(CommerceHierarchyService::class)->syncFromSelections($order, [
                ['item_type' => 'bundle', 'item_id' => $bundle->id],
            ]);
        });

        if ($orderStatus === 'paid') {
            return redirect()->route('dashboard')
                ->with('status', 'Bundle purchased! Your challenges are ready to play.');
        }

        if (Settings::isPaymentSandbox() && $order && $order->status === 'pending') {
            return redirect()->route('checkout.show', $order)
                ->with('status', 'Please complete the sandbox payment to unlock your bundle.');
        }

        return redirect()->route('dashboard')
            ->with('status', 'Your bundle order has been saved, but online payment is not open yet.');
    }
}
