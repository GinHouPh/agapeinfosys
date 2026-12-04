<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Services\Payments\Drivers\CashfreeDriver;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * A client's subscriptions, including self-service cancellation.
 */
class SubscriptionController extends Controller
{
    /**
     * Every subscription held under the client's email address.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $subscriptions = $user->subscriptions()
            ->when(! $user->hasVerifiedEmail(), fn ($query) => $query->whereRaw('1 = 0'))
            ->with(['product', 'plan', 'lastOrder'])
            ->orderByDesc('id')
            ->paginate(12);

        return view('dashboard.subscriptions.index', compact('subscriptions'));
    }

    /**
     * Cancel the auto-renewal of an active subscription.
     *
     * Access continues until the end of the period already paid for; the
     * cancellation is also reflected in the entitlement API so connected
     * product sites stop renewing the subscriber.
     */
    public function cancel(Request $request, Subscription $subscription): RedirectResponse
    {
        $user = $request->user();

        abort_unless(
            $user->hasVerifiedEmail() && strcasecmp((string) $subscription->email, (string) $user->email) === 0,
            404
        );

        if ($subscription->status !== SubscriptionStatus::Active) {
            return back()->with('status', 'This subscription is not active, so there is nothing to cancel.');
        }

        $subscription->loadMissing('lastOrder.gateway');
        $lastOrder = $subscription->lastOrder;

        if ($lastOrder !== null && $lastOrder->gateway?->driver === 'cashfree') {
            try {
                (new CashfreeDriver($lastOrder->gateway))->cancelSubscription($lastOrder->paymentReference());
            } catch (\Throwable $e) {
                Log::warning('Failed to cancel remote Cashfree subscription: '.$e->getMessage(), [
                    'subscription_id' => $subscription->id,
                ]);
            }
        }

        $subscription->update([
            'status' => SubscriptionStatus::Cancelled,
            'cancelled_at' => now(),
        ]);

        $message = 'Subscription cancelled. No further renewals will be taken';

        if ($subscription->ends_at !== null) {
            $message .= ', and your access continues until '.$subscription->ends_at->format('d M Y').'.';
        } else {
            $message .= '.';
        }

        return back()->with('status', $message);
    }
}
