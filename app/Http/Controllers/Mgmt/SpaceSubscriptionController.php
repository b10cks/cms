<?php

namespace App\Http\Controllers\Mgmt;

use App\Actions\Subscription\ActivateDirectSubscription;
use App\Actions\Subscription\StartSubscriptionCheckout;
use App\Actions\Subscription\SyncSubscriptionFromStripe;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Management\SubscriptionResource;
use App\Models\Management\Plan;
use App\Models\Management\Space;
use App\Models\Management\Subscription;
use App\Services\Stripe\StripeBilling;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\InvalidRequestException;

class SpaceSubscriptionController extends Controller
{
    public function __construct(
        private StripeBilling $stripe,
        private SyncSubscriptionFromStripe $sync,
    ) {}

    /**
     * List all subscriptions for a space.
     */
    public function index(Space $space): ResourceCollection
    {
        $this->authorize('viewBilling', $space);

        $subscriptions = Subscription::where('space_id', $space->id)
            ->with('plan')
            ->latest()
            ->get();

        return SubscriptionResource::collection($subscriptions);
    }

    /**
     * Get the current active subscription (with plan and quotas).
     */
    public function current(Space $space): JsonResponse
    {
        $this->authorize('viewBilling', $space);

        // Return active subscription first; fall back to the most recent pending one
        // so the frontend can show a "payment pending" notice.
        $subscription = Subscription::where('space_id', $space->id)
            ->active()
            ->with('plan')
            ->latest()
            ->first()
            ?? Subscription::where('space_id', $space->id)
                ->where('status', SubscriptionStatus::Pending->value)
                ->with('plan')
                ->latest()
                ->first()
            ?? Subscription::where('space_id', $space->id)
                ->with('plan')
                ->latest()
                ->first();

        if (! $subscription) {
            return response()->json(['data' => null]);
        }

        return response()->json(['data' => new SubscriptionResource($subscription)]);
    }

    /**
     * Buy or switch to a plan. A paid space changes the price of its Stripe
     * subscription; otherwise this returns a checkout URL.
     */
    public function checkout(Request $request, Space $space, StartSubscriptionCheckout $startCheckout): JsonResponse
    {
        $this->authorize('manageBilling', $space);

        $validated = $request->validate([
            'plan_id' => 'required|string|exists:plans,id',
            'interval' => 'sometimes|string|in:month,year',
        ]);

        $plan = Plan::findOrFail($validated['plan_id']);
        $interval = $validated['interval'] ?? 'month';

        if (! $plan->is_active || ! $plan->isAvailableForSpace($space)) {
            return response()->json(['message' => 'This plan is not available for this space.'], 422);
        }

        if (! empty($plan->contact_url)) {
            return response()->json(['message' => 'This plan requires contacting us directly. Please use the provided contact link.'], 422);
        }

        if ($plan->is_free) {
            return $this->switchToFreePlan($space, $plan);
        }

        if ($interval === 'year' && ! $plan->supportsYearly()) {
            return response()->json(['message' => 'This plan does not offer yearly billing.'], 422);
        }

        if (! $this->stripe->isConfigured()) {
            return response()->json(['message' => 'Payment provider not configured.'], 503);
        }

        $priceId = $plan->priceIdForInterval($interval);

        if (empty($priceId)) {
            return response()->json(['message' => 'This plan is not available for purchase.'], 422);
        }

        // Block if a payment is already pending for any plan.
        // Use POST /subscriptions/reinit to resume a pending checkout for the same plan.
        // The user must cancel the pending subscription first before switching plans.
        $existingPending = Subscription::where('space_id', $space->id)
            ->where('status', SubscriptionStatus::Pending->value)
            ->whereNull('stripe_subscription_id')
            ->first();

        if ($existingPending) {
            $samePlan = $existingPending->plan_id === $plan->id;

            return response()->json([
                'message' => $samePlan
                    ? 'A payment for this plan is already pending. Use "Complete payment" to resume it.'
                    : 'A payment for another plan is already pending. Complete or cancel it before switching plans.',
                'use_reinit' => $samePlan,
                'pending_plan_id' => $existingPending->plan_id,
            ], 409);
        }

        // Already on this exact plan and interval, in good standing — nothing to
        // buy. Deliberately limited to the paid-up statuses: past_due/unpaid must
        // be able to re-enter the payment flow, cancelled-with-grace resumes.
        $existingActive = Subscription::where('space_id', $space->id)
            ->where('plan_id', $plan->id)
            ->where('billing_interval', $interval)
            ->whereIn('status', SubscriptionStatus::activeValues())
            ->first();

        if ($existingActive) {
            return response()->json(['message' => 'Already subscribed to this plan.'], 422);
        }

        $existingPaid = Subscription::where('space_id', $space->id)
            ->active()
            ->whereNotNull('stripe_subscription_id')
            ->first();

        if ($existingPaid) {
            return $this->changePlan($existingPaid, $priceId);
        }

        try {
            return response()->json([
                'checkout_url' => $startCheckout->execute($space, $plan, $interval, auth()->user()),
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to create Stripe checkout', [
                'space_id' => $space->id,
                'plan_id' => $plan->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Failed to initiate checkout. Please try again.'], 500);
        }
    }

    /**
     * Re-initiate the checkout flow for a pending subscription.
     * No body required — the pending subscription and its plan are resolved automatically.
     */
    public function reinit(Space $space, StartSubscriptionCheckout $startCheckout): JsonResponse
    {
        $this->authorize('manageBilling', $space);

        $pending = Subscription::where('space_id', $space->id)
            ->where('status', SubscriptionStatus::Pending->value)
            ->whereNull('stripe_subscription_id')
            ->with('plan')
            ->latest()
            ->first();

        if (! $pending) {
            return response()->json(['message' => 'No pending subscription found for this space.'], 404);
        }

        $plan = $pending->plan;

        if (! $plan || empty($plan->priceIdForInterval($pending->billing_interval))) {
            return response()->json(['message' => 'The pending plan is not available for purchase.'], 422);
        }

        if (! $this->stripe->isConfigured()) {
            return response()->json(['message' => 'Payment provider not configured.'], 503);
        }

        try {
            return response()->json([
                'checkout_url' => $startCheckout->execute($space, $plan, $pending->billing_interval, auth()->user(), $pending),
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to reinit Stripe checkout for pending subscription', [
                'space_id' => $space->id,
                'subscription_id' => $pending->id,
                'plan_id' => $plan->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Failed to initiate payment. Please try again.'], 500);
        }
    }

    /**
     * Discard an abandoned pending checkout. A pending subscription blocks new
     * checkouts (deliberately), so this is the way out when the user changed
     * their mind instead of completing the payment.
     */
    public function discardPending(Space $space): JsonResponse
    {
        $this->authorize('manageBilling', $space);

        // Only checkouts that never produced a Stripe subscription — one with
        // a Stripe id is mid-webhook and resolves on its own.
        $pending = Subscription::where('space_id', $space->id)
            ->where('status', SubscriptionStatus::Pending->value)
            ->whereNull('stripe_subscription_id')
            ->get();

        foreach ($pending as $subscription) {
            if ($subscription->stripe_checkout_session_id !== null && $this->stripe->isConfigured()) {
                try {
                    $this->stripe->expireCheckoutSession($subscription->stripe_checkout_session_id);
                } catch (\Throwable $e) {
                    Log::warning('Could not expire a discarded Stripe checkout', [
                        'subscription_id' => $subscription->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            $subscription->update([
                'status' => SubscriptionStatus::Expired->value,
                'ends_at' => now(),
            ]);
        }

        return response()->json(null, 204);
    }

    /**
     * Cancel the active subscription at period end. Entitlements continue until
     * the end of the paid period (grace), then the space falls back to Free.
     */
    public function cancel(Space $space): JsonResponse
    {
        $this->authorize('manageBilling', $space);

        $subscription = Subscription::where('space_id', $space->id)
            ->whereIn('status', SubscriptionStatus::liveValues())
            ->whereNotNull('stripe_subscription_id')
            ->latest()
            ->first();

        if (! $subscription) {
            return response()->json(['message' => 'No active paid subscription found.'], 404);
        }

        if (! $this->stripe->isConfigured()) {
            return response()->json(['message' => 'Payment provider not configured.'], 503);
        }

        try {
            $this->cancelAtStripe($subscription);

            return response()->json(['message' => 'Subscription cancelled. Access continues until the end of the billing period.']);
        } catch (\Throwable $e) {
            Log::error('Failed to cancel Stripe subscription', [
                'space_id' => $space->id,
                'stripe_subscription_id' => $subscription->stripe_subscription_id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Failed to cancel subscription. Please try again.'], 500);
        }
    }

    /**
     * Resume a subscription that was cancelled but is still within its paid
     * period, so it renews normally again.
     */
    public function resume(Space $space): JsonResponse
    {
        $this->authorize('manageBilling', $space);

        $subscription = Subscription::where('space_id', $space->id)
            ->where('status', SubscriptionStatus::Cancelled->value)
            ->where('ends_at', '>', now())
            ->whereNotNull('stripe_subscription_id')
            ->latest()
            ->first();

        if (! $subscription) {
            return response()->json(['message' => 'No resumable subscription found.'], 404);
        }

        if (! $this->stripe->isConfigured()) {
            return response()->json(['message' => 'Payment provider not configured.'], 503);
        }

        try {
            $this->sync->fromStripe($this->stripe->undoCancellation($subscription->stripe_subscription_id));

            return response()->json(['message' => 'Subscription resumed.']);
        } catch (\Throwable $e) {
            Log::error('Failed to resume Stripe subscription', [
                'space_id' => $space->id,
                'stripe_subscription_id' => $subscription->stripe_subscription_id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Failed to resume subscription. Please try again.'], 500);
        }
    }

    /**
     * Open the Customer Portal of the space's billing account.
     *
     * Returns a link to Stripe's portal for payment method, billing address
     * and invoices. Made per request because portal links expire.
     */
    public function portal(Space $space): JsonResponse
    {
        $this->authorize('manageBilling', $space);

        $customerId = Subscription::where('space_id', $space->id)
            ->whereNotNull('stripe_customer_id')
            ->latest()
            ->value('stripe_customer_id');

        if (! $customerId) {
            return response()->json(['message' => 'This space has no billing account.'], 404);
        }

        if (! $this->stripe->isConfigured()) {
            return response()->json(['message' => 'Payment provider not configured.'], 503);
        }

        try {
            return response()->json([
                'url' => $this->stripe->portalUrl($customerId, config('app.url')."/{$space->id}/settings/subscription"),
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to open the Stripe customer portal', [
                'space_id' => $space->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Failed to open billing management. Please try again.'], 500);
        }
    }

    /**
     * Switch a paid subscription to another price. A failure is reported, never
     * answered with a new checkout: that would leave the space with two paid
     * subscriptions.
     */
    private function changePlan(Subscription $subscription, string $priceId): JsonResponse
    {
        try {
            $remote = $this->stripe->changePrice($subscription->stripe_subscription_id, $priceId);
            $this->sync->fromStripe($remote);
        } catch (\Throwable $e) {
            Log::error('Failed to change Stripe subscription price', [
                'space_id' => $subscription->space_id,
                'stripe_subscription_id' => $subscription->stripe_subscription_id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Failed to change the plan. Please try again.'], 500);
        }

        // The change waits for its prorated invoice. A declined payment
        // leaves the old plan in place.
        if ($remote->pending_update !== null) {
            return response()->json([
                'message' => 'The payment for the plan change failed. Update your payment method under "Manage billing" and try again.',
            ], 402);
        }

        return response()->json(['checkout_url' => null, 'upgraded' => true]);
    }

    /**
     * Downgrade to the free plan. A live paid subscription is cancelled at
     * period end and keeps its entitlements until then; the free plan is
     * auto-enrolled once it lapses. Without a paid subscription the free plan
     * activates immediately.
     */
    private function switchToFreePlan(Space $space, Plan $plan): JsonResponse
    {
        // Already cancelled but paid through the period: keep the remaining
        // grace — reconciliation auto-enrolls Free once it lapses. Creating the
        // free subscription now would forfeit days the user already paid for.
        $inGrace = Subscription::where('space_id', $space->id)
            ->where('status', SubscriptionStatus::Cancelled->value)
            ->where('ends_at', '>', now())
            ->exists();

        $scheduled = [
            'checkout_url' => null,
            'scheduled' => true,
            'message' => 'Your paid plan stays active until the end of the billing period, then the space switches to Free.',
        ];

        if ($inGrace) {
            return response()->json($scheduled);
        }

        $existing = Subscription::where('space_id', $space->id)
            ->whereIn('status', SubscriptionStatus::liveValues())
            ->whereNotNull('stripe_subscription_id')
            ->first();

        if ($existing) {
            try {
                $this->cancelAtStripe($existing);

                return response()->json($scheduled);
            } catch (\Throwable $e) {
                Log::error('Failed to cancel Stripe subscription for downgrade', [
                    'space_id' => $space->id,
                    'stripe_subscription_id' => $existing->stripe_subscription_id,
                    'error' => $e->getMessage(),
                ]);

                return response()->json(['message' => 'Failed to schedule the downgrade. Please try again.'], 500);
            }
        }

        app(ActivateDirectSubscription::class)->execute($space->id, $plan);

        return response()->json(['checkout_url' => null]);
    }

    /**
     * Cancel at period end and mirror the result. Stripe refuses requests on
     * a subscription that already ended; then the local row ends now, without
     * grace, because nothing is paid through.
     */
    private function cancelAtStripe(Subscription $subscription): void
    {
        try {
            $this->sync->fromStripe($this->stripe->scheduleCancellation($subscription->stripe_subscription_id));
        } catch (InvalidRequestException $e) {
            Log::warning('Stripe refused cancellation; treating subscription as already ended', [
                'space_id' => $subscription->space_id,
                'stripe_subscription_id' => $subscription->stripe_subscription_id,
                'error' => $e->getMessage(),
            ]);

            $subscription->update([
                'status' => SubscriptionStatus::Cancelled->value,
                'ends_at' => now(),
            ]);
        }
    }
}
