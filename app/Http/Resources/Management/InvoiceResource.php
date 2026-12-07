<?php

namespace App\Http\Resources\Management;

use App\Services\Stripe\StripeBilling;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Wraps an already-normalized Stripe invoice array
 * (see {@see StripeBilling::invoices()}).
 *
 * @property-read array<string, mixed> $resource
 */
class InvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource['id'],
            'number' => $this->resource['number'],
            'total' => $this->resource['total'],
            'total_formatted' => $this->resource['total_formatted'],
            'currency' => $this->resource['currency'],
            'status' => $this->resource['status'],
            'billing_reason' => $this->resource['billing_reason'],
            'invoice_url' => $this->resource['invoice_url'],
            'created_at' => $this->resource['created_at'],
        ];
    }
}
