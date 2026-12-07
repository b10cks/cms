<?php

namespace App\Console\Commands;

use App\Actions\Subscription\SyncSubscriptionFromStripe;
use App\Services\Stripe\StripeBilling;
use Illuminate\Console\Command;

/**
 * Safety net for missed webhooks: re-reads every linked subscription that
 * isn't over and every pending checkout from Stripe.
 */
class SyncStripeSubscriptions extends Command
{
    protected $signature = 'subscriptions:sync-stripe';

    protected $description = 'Reconcile local subscriptions with Stripe';

    public function handle(StripeBilling $stripe, SyncSubscriptionFromStripe $sync): int
    {
        if (! $stripe->isConfigured()) {
            $this->warn('Stripe is not configured (STRIPE_SECRET is missing). Skipping.');

            return self::SUCCESS;
        }

        $this->info('Synced '.$sync->syncAll().' subscription(s) with Stripe.');

        return self::SUCCESS;
    }
}
