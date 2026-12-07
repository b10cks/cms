<?php

use App\Http\Controllers\Mgmt\StripeWebhookController;

// The controller verifies the Stripe-Signature header itself.
Route::post('stripe', StripeWebhookController::class)->name('stripe');
