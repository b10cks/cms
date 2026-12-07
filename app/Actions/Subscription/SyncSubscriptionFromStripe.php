<?php

namespace App\Actions\Subscription;

use App\Enums\SubscriptionStatus;
use App\Models\Management\Plan;
use App\Models\Management\Subscription;
use App\Services\Stripe\StripeBilling;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Checkout\Session;
use Stripe\Exception\ApiErrorException;
use Stripe\Subscription as StripeSubscription;

/**
 * Mirrors Stripe subscriptions onto local subscription rows. Webhooks, the
 * hourly reconciliation and the billing controller all go through here.
 *
 * The Stripe account also sells other products, so anything that can't be
 * tied to a local row is ignored (null), never created.
 */
class SyncSubscriptionFromStripe
{
    public function __construct(private StripeBilling $stripe) {}

    /**
     * Sync one Stripe subscription. The local row is found by its Stripe id,
     * else by the local id the checkout carried (metadata or
     * client_reference_id), and only while that row is not linked to another
     * Stripe subscription.
     */
    public function fromStripe(StripeSubscription $remote, ?string $localId = null): ?Subscription
    {
        $localId ??= $remote->metadata['b10cks_subscription_id'] ?? null;

        // The webhooks of one purchase sync the same rows at once, and InnoDB
        // answers their clashing gap locks with a deadlock that asks for a retry.
        $subscription = DB::transaction(function () use ($remote, $localId): ?Subscription {
            $subscription = $this->resolveLocal($remote->id, $localId);

            if (! $subscription) {
                return null;
            }

            $item = $remote->items->data[0];
            $price = $item->price;
            [$status, $endsAt] = $this->statusOf($remote, $item->current_period_end);

            $subscription->fill([
                'stripe_subscription_id' => $remote->id,
                'stripe_customer_id' => \is_string($remote->customer) ? $remote->customer : $remote->customer->id,
                'stripe_price_id' => $price->id,
                'stripe_checkout_session_id' => null,
                'status' => $status->value,
                'quantity' => $item->quantity ?? 1,
                'billing_interval' => $price->recurring?->interval === 'year' ? 'year' : 'month',
                'renews_at' => $this->time($item->current_period_end),
                'ends_at' => $endsAt,
                'trial_ends_at' => $this->time($remote->trial_end),
            ]);

            // An unknown price (changed in the Dashboard, say) keeps the plan
            // the row already has.
            if ($plan = Plan::forStripePrice($price->id)) {
                // `quotas` holds a negotiated override; it does not survive
                // a plan switch.
                if ($subscription->plan_id !== $plan->id) {
                    $subscription->quotas = null;
                }

                $subscription->plan_id = $plan->id;
                $subscription->name = $plan->getTranslatedName() ?? 'Subscription';
            }

            $subscription->save();

            return $subscription;
        }, attempts: 3);

        if ($subscription?->isActive()) {
            $this->retireConflicting($subscription);
        }

        return $subscription?->fresh(['plan', 'space']);
    }

    public function fromStripeId(string $stripeSubscriptionId, ?string $localId = null): ?Subscription
    {
        return $this->fromStripe($this->stripe->subscription($stripeSubscriptionId), $localId);
    }

    /**
     * A finished checkout links its subscription; an expired one ends the
     * pending row, so an abandoned purchase no longer blocks a new one.
     */
    public function fromCheckoutSession(Session $session): ?Subscription
    {
        $localId = $session->client_reference_id;

        if ($session->mode !== 'subscription' || $localId === null) {
            return null;
        }

        if ($session->status === 'complete' && $session->subscription !== null) {
            $stripeId = \is_string($session->subscription) ? $session->subscription : $session->subscription->id;

            return $this->fromStripeId($stripeId, $localId);
        }

        if ($session->status !== 'expired') {
            return null;
        }

        $pending = Subscription::query()
            ->whereKey($localId)
            ->where('status', SubscriptionStatus::Pending->value)
            ->whereNull('stripe_subscription_id')
            ->where('stripe_checkout_session_id', $session->id)
            ->first();

        $pending?->update(['status' => SubscriptionStatus::Expired->value, 'ends_at' => now()]);

        return $pending;
    }

    /**
     * Reconcile every linked subscription that isn't over yet, and every
     * pending checkout. Walks local rows, not the Stripe account, which is
     * shared with other products.
     */
    public function syncAll(): int
    {
        $synced = 0;

        $rows = Subscription::query()
            ->where(fn ($query) => $query
                ->where(fn ($query) => $query
                    ->whereNotNull('stripe_subscription_id')
                    ->where('status', '!=', SubscriptionStatus::Expired->value))
                ->orWhere(fn ($query) => $query
                    ->where('status', SubscriptionStatus::Pending->value)
                    ->whereNull('stripe_subscription_id')
                    ->whereNotNull('stripe_checkout_session_id')))
            ->get();

        foreach ($rows as $row) {
            try {
                $row->stripe_subscription_id !== null
                    ? $this->fromStripeId($row->stripe_subscription_id)
                    : $this->fromCheckoutSession($this->stripe->checkoutSession($row->stripe_checkout_session_id));
                $synced++;
            } catch (\Throwable $e) {
                Log::error('Failed to sync Stripe subscription', [
                    'subscription_id' => $row->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $synced;
    }

    private function resolveLocal(string $stripeId, ?string $localId): ?Subscription
    {
        $subscription = Subscription::where('stripe_subscription_id', $stripeId)->lockForUpdate()->first();

        if ($subscription || $localId === null) {
            return $subscription;
        }

        $candidate = Subscription::whereKey($localId)->lockForUpdate()->first();

        return $candidate && $candidate->stripe_subscription_id === null ? $candidate : null;
    }

    /**
     * Stripe status to local status, with the date access ends. A subscription
     * set to cancel stays entitled until then, which locally is `cancelled`
     * with a future `ends_at`.
     *
     * @return array{0: SubscriptionStatus, 1: ?Carbon}
     */
    private function statusOf(StripeSubscription $remote, int $periodEnd): array
    {
        $cancelAt = $remote->cancel_at ?? ($remote->cancel_at_period_end ? $periodEnd : null);

        $status = match ($remote->status) {
            'trialing' => SubscriptionStatus::OnTrial,
            'active' => SubscriptionStatus::Active,
            'past_due' => SubscriptionStatus::PastDue,
            'unpaid' => SubscriptionStatus::Unpaid,
            'paused' => SubscriptionStatus::Paused,
            'incomplete' => SubscriptionStatus::Pending,
            default => SubscriptionStatus::Expired,
        };

        if ($status === SubscriptionStatus::Expired) {
            return [$status, $this->time($remote->ended_at) ?? now()];
        }

        if ($cancelAt !== null && \in_array($status, [SubscriptionStatus::Active, SubscriptionStatus::OnTrial, SubscriptionStatus::PastDue], true)) {
            return [SubscriptionStatus::Cancelled, $this->time($cancelAt)];
        }

        return [$status, null];
    }

    /**
     * Once a subscription grants access, other pending or live rows of the
     * space end. A live one at Stripe is cancelled there too, so a space is
     * never billed twice.
     */
    private function retireConflicting(Subscription $subscription): void
    {
        $conflicting = Subscription::query()
            ->where('space_id', $subscription->space_id)
            ->whereKeyNot($subscription->id)
            ->where(fn ($query) => $query
                ->where('status', SubscriptionStatus::Pending->value)
                ->orWhereIn('status', SubscriptionStatus::liveValues()))
            ->get();

        foreach ($conflicting as $other) {
            if ($other->stripe_subscription_id !== null && $other->status !== SubscriptionStatus::Pending->value) {
                try {
                    $this->stripe->cancelNow($other->stripe_subscription_id);
                } catch (ApiErrorException $e) {
                    Log::warning('Could not cancel a replaced Stripe subscription', [
                        'space_id' => $subscription->space_id,
                        'stripe_subscription_id' => $other->stripe_subscription_id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            $other->update(['status' => SubscriptionStatus::Cancelled->value, 'ends_at' => now()]);
        }
    }

    private function time(?int $timestamp): ?Carbon
    {
        return $timestamp !== null ? Carbon::createFromTimestamp($timestamp) : null;
    }
}
