<?php

namespace Tests\Traits;

use App\Models\Management\Subscription;
use Stripe\Subscription as StripeSubscription;

/**
 * Stripe API objects as the sync and webhook code receive them, without
 * calling Stripe.
 */
trait BuildsStripeObjects
{
    /**
     * A Stripe subscription that came from the checkout of `$local`. A price id
     * ending in `_year` bills yearly.
     */
    protected function stripeSubscription(Subscription $local, string $priceId, string $status = 'active', array $overrides = []): StripeSubscription
    {
        return StripeSubscription::constructFrom(array_replace_recursive([
            'id' => 'sub_777001',
            'object' => 'subscription',
            'customer' => 'cus_555',
            'status' => $status,
            'cancel_at' => null,
            'cancel_at_period_end' => false,
            'trial_end' => null,
            'ended_at' => null,
            'pending_update' => null,
            'metadata' => ['b10cks_subscription_id' => $local->id, 'space_id' => $local->space_id],
            'items' => [
                'object' => 'list',
                'data' => [[
                    'id' => 'si_1',
                    'object' => 'subscription_item',
                    'quantity' => 1,
                    'current_period_end' => now()->addMonth()->timestamp,
                    'price' => [
                        'id' => $priceId,
                        'object' => 'price',
                        'recurring' => ['interval' => str_ends_with($priceId, '_year') ? 'year' : 'month'],
                    ],
                ]],
            ],
        ], $overrides));
    }
}
