<?php

namespace App\Services\Stripe;

use App\Actions\Subscription\SyncSubscriptionFromStripe;
use App\Http\Resources\Management\InvoiceResource;
use App\Models\Management\Subscription;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;
use Stripe\Checkout\Session;
use Stripe\Event;
use Stripe\Invoice;
use Stripe\StripeClient;
use Stripe\Subscription as StripeSubscription;
use Stripe\Webhook;

/**
 * Space subscriptions on Stripe Managed Payments: Stripe (through Link) is the
 * merchant of record, checkout runs on hosted Checkout Sessions only, and
 * customers manage their orders on link.com or in the Customer Portal.
 *
 * The client runs on the API version stripe-php pins. Mapping Stripe state to
 * local subscriptions lives in {@see SyncSubscriptionFromStripe}.
 */
class StripeBilling
{
    /** Currencies Stripe counts in whole units, not cents. Adaptive Pricing can bill in any of them. */
    private const ZERO_DECIMAL_CURRENCIES = [
        'BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'MGA',
        'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF',
    ];

    private ?StripeClient $client = null;

    public function isConfigured(): bool
    {
        return filled(config('services.stripe.secret'));
    }

    /**
     * Start a hosted checkout for a pending local subscription. The local id
     * travels as server-set metadata, so a buyer can't attach a purchase to
     * another space.
     */
    public function createCheckout(Subscription $pending, string $priceId, string $email, string $returnUrl): Session
    {
        $metadata = [
            'b10cks_subscription_id' => $pending->id,
            'space_id' => $pending->space_id,
        ];

        return $this->client()->checkout->sessions->create([
            'mode' => 'subscription',
            'managed_payments' => ['enabled' => true],
            'line_items' => [['price' => $priceId, 'quantity' => 1]],
            'customer_email' => $email,
            'client_reference_id' => $pending->id,
            'metadata' => $metadata,
            'subscription_data' => ['metadata' => $metadata],
            'success_url' => $returnUrl.'?checkout=success',
            'cancel_url' => $returnUrl,
        ]);
    }

    public function checkoutSession(string $sessionId): Session
    {
        return $this->client()->checkout->sessions->retrieve($sessionId);
    }

    /** Close an open checkout. One that already completed or expired is left as it is. */
    public function expireCheckoutSession(string $sessionId): void
    {
        if ($this->checkoutSession($sessionId)->status === 'open') {
            $this->client()->checkout->sessions->expire($sessionId);
        }
    }

    public function subscription(string $subscriptionId): StripeSubscription
    {
        return $this->client()->subscriptions->retrieve($subscriptionId);
    }

    /**
     * Move a subscription to another price. The prorated difference is
     * invoiced at once, and the change only applies once that invoice is paid.
     */
    public function changePrice(string $subscriptionId, string $priceId): StripeSubscription
    {
        $subscription = $this->undoCancellation($subscriptionId);

        return $this->client()->subscriptions->update($subscriptionId, [
            'items' => [['id' => $subscription->items->data[0]->id, 'price' => $priceId]],
            'proration_behavior' => 'always_invoice',
            'payment_behavior' => 'pending_if_incomplete',
        ]);
    }

    public function scheduleCancellation(string $subscriptionId): StripeSubscription
    {
        return $this->client()->subscriptions->update($subscriptionId, ['cancel_at_period_end' => true]);
    }

    /**
     * Keep a subscription that is set to cancel. Our cancel sets
     * `cancel_at_period_end`; the Customer Portal may set `cancel_at` instead,
     * which is cleared with an empty value. Returns it unchanged otherwise.
     */
    public function undoCancellation(string $subscriptionId): StripeSubscription
    {
        $subscription = $this->subscription($subscriptionId);

        $params = match (true) {
            $subscription->cancel_at_period_end => ['cancel_at_period_end' => false],
            $subscription->cancel_at !== null => ['cancel_at' => ''],
            default => null,
        };

        return $params === null
            ? $subscription
            : $this->client()->subscriptions->update($subscriptionId, $params);
    }

    public function cancelNow(string $subscriptionId): StripeSubscription
    {
        return $this->client()->subscriptions->cancel($subscriptionId);
    }

    /** A short-lived Customer Portal link: payment method, invoices, cancellation. */
    public function portalUrl(string $customerId, string $returnUrl): string
    {
        return $this->client()->billingPortal->sessions->create([
            'customer' => $customerId,
            'return_url' => $returnUrl,
        ])->url;
    }

    /**
     * The invoices of one subscription, newest first, in the shape
     * {@see InvoiceResource} exposes.
     *
     * @return list<array{id: string, number: ?string, total: int, total_formatted: string, currency: string, status: ?string, billing_reason: ?string, invoice_url: ?string, created_at: string}>
     */
    public function invoices(string $subscriptionId): array
    {
        $invoices = $this->client()->invoices->all(['subscription' => $subscriptionId, 'limit' => 100]);

        return array_map($this->normalizeInvoice(...), $invoices->data);
    }

    /**
     * Active price ids by lookup key. Keys with no active price are left out.
     *
     * @param  list<string>  $lookupKeys
     * @return array<string, string>
     */
    public function priceIdsByLookupKey(array $lookupKeys): array
    {
        $ids = [];

        // Stripe filters at most ten lookup keys per request.
        foreach (array_chunk($lookupKeys, 10) as $chunk) {
            foreach ($this->client()->prices->all(['lookup_keys' => $chunk, 'active' => true, 'limit' => 10])->data as $price) {
                $ids[$price->lookup_key] = $price->id;
            }
        }

        return $ids;
    }

    /** Verify a webhook payload against its `Stripe-Signature` header. */
    public function constructEvent(string $payload, string $signature): Event
    {
        return Webhook::constructEvent($payload, $signature, (string) config('services.stripe.webhook_secret'));
    }

    private function normalizeInvoice(Invoice $invoice): array
    {
        $currency = strtoupper($invoice->currency);
        $major = \in_array($currency, self::ZERO_DECIMAL_CURRENCIES, true) ? $invoice->total : $invoice->total / 100;

        return [
            'id' => $invoice->id,
            'number' => $invoice->number,
            'total' => $invoice->total,
            'total_formatted' => (string) Number::currency($major, $currency),
            'currency' => $currency,
            'status' => $invoice->status,
            'billing_reason' => $invoice->billing_reason,
            'invoice_url' => $invoice->hosted_invoice_url,
            'created_at' => Carbon::createFromTimestamp($invoice->created)->toIso8601String(),
        ];
    }

    private function client(): StripeClient
    {
        return $this->client ??= new StripeClient((string) config('services.stripe.secret'));
    }
}
