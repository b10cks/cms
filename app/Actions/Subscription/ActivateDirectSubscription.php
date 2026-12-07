<?php

namespace App\Actions\Subscription;

use App\Enums\SubscriptionStatus;
use App\Models\Management\Plan;
use App\Models\Management\Subscription;

/**
 * Activate a subscription for a plan directly, without a Stripe checkout —
 * free plans, and paid plans in environments where payments are not configured.
 * The single source of truth for the "become subscribed without paying" payload;
 * saving fires the Subscription observer (AI key + period reconciliation).
 */
class ActivateDirectSubscription
{
    public function execute(string $spaceId, Plan $plan): Subscription
    {
        return Subscription::updateOrCreate(
            ['space_id' => $spaceId, 'plan_id' => $plan->id],
            [
                'name' => $plan->getTranslatedName() ?? ($plan->is_free ? 'Free' : 'Subscription'),
                'status' => SubscriptionStatus::Active->value,
                'stripe_subscription_id' => null,
                'stripe_price_id' => null,
                'stripe_checkout_session_id' => null,
                'quantity' => 1,
                'billing_interval' => 'month',
                // Quotas stay null — plan defaults resolve at read time.
                'quotas' => null,
                'ends_at' => null,
            ]
        );
    }
}
