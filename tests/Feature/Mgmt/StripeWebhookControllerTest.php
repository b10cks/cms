<?php

namespace Tests\Feature\Mgmt;

use App\Http\Controllers\Mgmt\StripeWebhookController;
use App\Models\Management\Plan;
use App\Models\Management\Space;
use App\Models\Management\Subscription;
use App\Services\Stripe\StripeBilling;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Testing\TestResponse;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Stripe\Subscription as StripeSubscription;
use Tests\TestCase;
use Tests\Traits\BuildsStripeObjects;

#[CoversClass(StripeWebhookController::class)]
class StripeWebhookControllerTest extends TestCase
{
    use BuildsStripeObjects;
    use LazilyRefreshDatabase;

    private const SECRET = 'whsec_test';

    private Space $space;

    private Plan $plan;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.stripe.webhook_secret' => self::SECRET]);

        $this->space = Space::factory()->create();
        $this->plan = Plan::create([
            'name' => ['en' => 'Growth', 'default' => 'Growth'],
            'price' => '49.00',
            'yearly_price' => '490.00',
            'period' => 'month',
            'quotas' => ['traffic' => 1000],
            'stripe_price_id' => 'price_growth_month',
            'stripe_price_id_yearly' => 'price_growth_year',
            'is_free' => false,
            'is_public' => true,
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    #[Test]
    public function it_rejects_an_invalid_signature(): void
    {
        $this->call('POST', route('webhooks.stripe'), server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => 't=1,v1=forged',
        ], content: '{"id":"evt_1"}')->assertStatus(400);
    }

    #[Test]
    public function a_completed_checkout_links_and_activates_the_pending_subscription(): void
    {
        $pending = $this->pending();
        $this->stripeReturns($this->stripeSubscription($pending, 'price_growth_year'));

        $this->postEvent('checkout.session.completed', [
            'id' => 'cs_1',
            'object' => 'checkout.session',
            'mode' => 'subscription',
            'status' => 'complete',
            'client_reference_id' => $pending->id,
            'subscription' => 'sub_777001',
        ])->assertOk();

        $pending->refresh();
        $this->assertSame('active', $pending->status);
        $this->assertSame('sub_777001', $pending->stripe_subscription_id);
        $this->assertSame('cus_555', $pending->stripe_customer_id);
        $this->assertSame('year', $pending->billing_interval);
        $this->assertNull($pending->stripe_checkout_session_id);
    }

    #[Test]
    public function a_cancellation_at_period_end_keeps_access_until_then(): void
    {
        $linked = $this->linked();
        $periodEnd = now()->addDays(12)->startOfSecond();
        $this->stripeReturns($this->stripeSubscription($linked, 'price_growth_month', overrides: [
            'cancel_at_period_end' => true,
            'items' => ['data' => [['current_period_end' => $periodEnd->timestamp]]],
        ]));

        $this->postEvent('customer.subscription.updated', ['id' => 'sub_777001', 'object' => 'subscription'])->assertOk();

        $linked->refresh();
        $this->assertSame('cancelled', $linked->status);
        $this->assertTrue($linked->ends_at->equalTo($periodEnd));
        $this->assertTrue($linked->isActive());
    }

    #[Test]
    public function an_ended_subscription_falls_back_to_a_running_free_period(): void
    {
        $free = Plan::create([
            'name' => ['en' => 'Free', 'default' => 'Free'],
            'price' => '0.00',
            'period' => 'month',
            'quotas' => ['traffic' => 10],
            'is_free' => true,
            'is_public' => true,
            'is_active' => true,
            'sort_order' => 0,
        ]);
        $linked = $this->linked();
        $this->stripeReturns($this->stripeSubscription($linked, 'price_growth_month', 'canceled'));

        $this->postEvent('customer.subscription.deleted', ['id' => 'sub_777001', 'object' => 'subscription'])->assertOk();

        $this->assertSame('expired', $linked->fresh()->status);
        $this->assertSame([$free->id], $this->space->subscriptionPeriods()->open()->pluck('plan_id')->all());
    }

    #[Test]
    public function a_failed_renewal_marks_the_subscription_past_due(): void
    {
        $linked = $this->linked();
        $this->stripeReturns($this->stripeSubscription($linked, 'price_growth_month', 'past_due'));

        $this->postEvent('invoice.payment_failed', [
            'id' => 'in_1',
            'object' => 'invoice',
            'parent' => ['subscription_details' => ['subscription' => 'sub_777001']],
        ])->assertOk();

        $this->assertSame('past_due', $linked->fresh()->status);
    }

    #[Test]
    public function a_replayed_event_is_processed_once(): void
    {
        $linked = $this->linked();
        $this->stripeReturns($this->stripeSubscription($linked, 'price_growth_month'), times: 1);

        $this->postEvent('customer.subscription.updated', ['id' => 'sub_777001', 'object' => 'subscription'])->assertOk();
        $this->postEvent('customer.subscription.updated', ['id' => 'sub_777001', 'object' => 'subscription'])->assertOk();
    }

    #[Test]
    public function events_of_the_accounts_other_products_are_ignored(): void
    {
        $this->partialMock(StripeBilling::class, fn (MockInterface $mock) => $mock->shouldNotReceive('subscription'));

        $this->postEvent('customer.subscription.created', [
            'id' => 'sub_relay',
            'object' => 'subscription',
            'metadata' => ['product' => 'relay_family'],
        ])->assertOk();
    }

    #[Test]
    public function a_second_subscription_cannot_take_over_a_linked_row(): void
    {
        $linked = $this->linked();
        // A late second checkout of the same pending row.
        $this->stripeReturns($this->stripeSubscription($linked, 'price_growth_month', overrides: ['id' => 'sub_other']));

        $this->postEvent('checkout.session.completed', [
            'id' => 'cs_2',
            'object' => 'checkout.session',
            'mode' => 'subscription',
            'status' => 'complete',
            'client_reference_id' => $linked->id,
            'subscription' => 'sub_other',
        ])->assertOk();

        $this->assertSame('sub_777001', $linked->fresh()->stripe_subscription_id);
    }

    #[Test]
    public function an_expired_checkout_ends_the_pending_subscription(): void
    {
        $pending = $this->pending();

        $this->postEvent('checkout.session.expired', [
            'id' => 'cs_1',
            'object' => 'checkout.session',
            'mode' => 'subscription',
            'status' => 'expired',
            'client_reference_id' => $pending->id,
        ])->assertOk();

        $this->assertSame('expired', $pending->fresh()->status);
    }

    private function pending(): Subscription
    {
        return Subscription::create([
            'space_id' => $this->space->id,
            'plan_id' => $this->plan->id,
            'name' => 'Growth',
            'status' => 'pending',
            'quantity' => 1,
            'billing_interval' => 'year',
            'stripe_checkout_session_id' => 'cs_1',
        ]);
    }

    private function linked(): Subscription
    {
        return Subscription::create([
            'space_id' => $this->space->id,
            'plan_id' => $this->plan->id,
            'name' => 'Growth',
            'status' => 'active',
            'quantity' => 1,
            'stripe_subscription_id' => 'sub_777001',
            'stripe_customer_id' => 'cus_555',
        ]);
    }

    private function stripeReturns(StripeSubscription $remote, ?int $times = null): void
    {
        $this->partialMock(StripeBilling::class, function (MockInterface $mock) use ($remote, $times): void {
            $expectation = $mock->shouldReceive('subscription')->with($remote->id)->andReturn($remote);
            $times !== null ? $expectation->times($times) : $expectation->atLeast()->once();
        });
    }

    /** Post an event signed the way Stripe signs it. */
    private function postEvent(string $type, array $object): TestResponse
    {
        $payload = json_encode([
            'id' => 'evt_'.md5($type.json_encode($object)),
            'object' => 'event',
            'type' => $type,
            'data' => ['object' => $object],
        ], JSON_THROW_ON_ERROR);
        $timestamp = time();
        $signature = hash_hmac('sha256', "{$timestamp}.{$payload}", self::SECRET);

        return $this->call('POST', route('webhooks.stripe'), server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
        ], content: $payload);
    }
}
