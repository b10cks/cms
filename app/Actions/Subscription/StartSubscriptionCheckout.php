<?php

namespace App\Actions\Subscription;

use App\Enums\SubscriptionStatus;
use App\Models\Management\Plan;
use App\Models\Management\Space;
use App\Models\Management\Subscription;
use App\Models\User;
use App\Services\Stripe\StripeBilling;

/**
 * Start (or restart) the hosted Stripe checkout for a paid plan. The pending
 * local row exists before Stripe sees the purchase, so its id can travel in
 * the checkout and link the resulting subscription back to it.
 */
class StartSubscriptionCheckout
{
    public function __construct(private StripeBilling $stripe) {}

    /** @return string The checkout URL to send the buyer to. */
    public function execute(Space $space, Plan $plan, string $interval, User $user, ?Subscription $pending = null): string
    {
        $priceId = $plan->priceIdForInterval($interval)
            ?? throw new \LogicException("Plan {$plan->id} has no Stripe price for '{$interval}'.");

        $pending ??= Subscription::updateOrCreate(
            ['space_id' => $space->id, 'status' => SubscriptionStatus::Pending->value, 'plan_id' => $plan->id],
            [
                'name' => $plan->getTranslatedName() ?? 'Subscription',
                'stripe_subscription_id' => null,
                'quantity' => 1,
                'billing_interval' => $interval,
            ],
        );

        // A pending row has one open checkout at a time. An older session that
        // completed later would buy a subscription nothing links to.
        if ($pending->stripe_checkout_session_id !== null) {
            $this->stripe->expireCheckoutSession($pending->stripe_checkout_session_id);
        }

        $session = $this->stripe->createCheckout(
            $pending,
            $priceId,
            $user->email,
            config('app.url')."/{$space->id}/settings/subscription",
        );

        $pending->update(['stripe_price_id' => $priceId, 'stripe_checkout_session_id' => $session->id]);

        return $session->url;
    }
}
