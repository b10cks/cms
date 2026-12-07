<?php

namespace App\Http\Controllers\Mgmt;

use App\Http\Controllers\Controller;
use App\Http\Resources\Management\InvoiceResource;
use App\Models\Management\Space;
use App\Models\Management\Subscription;
use App\Services\Stripe\StripeBilling;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SpaceInvoiceController extends Controller
{
    /**
     * List the space's Stripe invoices (newest first). Returns an empty
     * collection for free spaces or when Stripe is unreachable; the Customer
     * Portal and the Link receipts remain the source of truth.
     */
    public function __invoke(Space $space, StripeBilling $stripe): ResourceCollection
    {
        $this->authorize('viewBilling', $space);

        // Invoices are read per subscription of this space. A customer can pay
        // for several spaces, so its invoices are not this space's invoices.
        $subscriptionIds = Subscription::where('space_id', $space->id)
            ->whereNotNull('stripe_subscription_id')
            ->pluck('stripe_subscription_id')
            ->unique()
            ->values();

        if (! $stripe->isConfigured() || $subscriptionIds->isEmpty()) {
            return InvoiceResource::collection([]);
        }

        try {
            // A failing closure leaves the cache untouched, so errors are
            // never cached — only successful responses are kept for 5 minutes.
            $invoices = Cache::remember(
                "stripe.invoices.{$space->id}.".sha1($subscriptionIds->implode(',')),
                now()->addMinutes(5),
                fn () => $subscriptionIds
                    ->flatMap(fn (string $id): array => $stripe->invoices($id))
                    ->sortByDesc('created_at')
                    ->values()
                    ->all()
            );
        } catch (\Throwable $e) {
            Log::warning('Failed to list Stripe invoices', [
                'space' => $space->id,
                'error' => $e->getMessage(),
            ]);

            $invoices = [];
        }

        return InvoiceResource::collection($invoices);
    }
}
