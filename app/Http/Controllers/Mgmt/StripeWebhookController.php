<?php

namespace App\Http\Controllers\Mgmt;

use App\Actions\Subscription\SyncSubscriptionFromStripe;
use App\Models\Management\Subscription;
use App\Services\Stripe\StripeBilling;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Stripe\Event;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Invoice;
use Stripe\Subscription as StripeSubscription;

/**
 * Stripe webhook for space subscriptions. The endpoint subscribes to:
 * checkout.session.completed, checkout.session.expired,
 * customer.subscription.created|updated|deleted, invoice.paid,
 * invoice.payment_failed.
 *
 * Subscription events re-fetch the subscription instead of trusting the event
 * body, so events arriving out of order still end in the current state.
 */
class StripeWebhookController
{
    public function __invoke(Request $request, StripeBilling $stripe, SyncSubscriptionFromStripe $sync): JsonResponse
    {
        try {
            $event = $stripe->constructEvent($request->getContent(), (string) $request->header('Stripe-Signature'));
        } catch (SignatureVerificationException|\UnexpectedValueException) {
            return response()->json(['message' => 'Invalid signature.'], 400);
        }

        // Stripe retries and may deliver an event twice. Cache::add is atomic,
        // so concurrent duplicates collapse to one run.
        $dedupKey = "stripe_webhook:{$event->id}";

        if (! Cache::add($dedupKey, true, now()->addDays(7))) {
            return response()->json(['message' => 'OK']);
        }

        try {
            $this->handle($event, $sync);
        } catch (\Throwable $e) {
            // Let Stripe's retry of this event run instead of being skipped.
            Cache::forget($dedupKey);

            Log::error('Stripe webhook processing failed', [
                'event' => $event->type,
                'event_id' => $event->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Webhook processing failed.'], 500);
        }

        return response()->json(['message' => 'OK']);
    }

    private function handle(Event $event, SyncSubscriptionFromStripe $sync): void
    {
        $object = $event->data->object;

        match ($event->type) {
            'checkout.session.completed',
            'checkout.session.expired' => $sync->fromCheckoutSession($object),

            'customer.subscription.created',
            'customer.subscription.updated',
            'customer.subscription.deleted' => $this->isOurs($object->id, $object)
                ? $sync->fromStripeId($object->id)
                : null,

            'invoice.paid',
            'invoice.payment_failed' => ($id = $this->invoiceSubscriptionId($object)) && $this->isOurs($id)
                ? $sync->fromStripeId($id)
                : null,

            default => null,
        };
    }

    /**
     * Whether a Stripe subscription belongs to a space. The account also
     * sells other products, whose events are ignored without an API call.
     */
    private function isOurs(string $stripeSubscriptionId, ?StripeSubscription $subscription = null): bool
    {
        return isset($subscription?->metadata['b10cks_subscription_id'])
            || Subscription::where('stripe_subscription_id', $stripeSubscriptionId)->exists();
    }

    private function invoiceSubscriptionId(Invoice $invoice): ?string
    {
        $subscription = $invoice->parent?->subscription_details?->subscription;

        return \is_string($subscription) ? $subscription : $subscription?->id;
    }
}
