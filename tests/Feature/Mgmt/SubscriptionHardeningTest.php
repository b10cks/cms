<?php

namespace Tests\Feature\Mgmt;

use App\Actions\Subscription\SyncSubscriptionFromStripe;
use App\Models\Management\Plan;
use App\Models\Management\Space;
use App\Models\Management\Subscription;
use App\Models\Management\Team;
use App\Models\User;
use App\Services\Stripe\StripeBilling;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\Test;
use Stripe\Exception\ApiConnectionException;
use Stripe\Exception\InvalidRequestException;
use Tests\TestCase;
use Tests\Traits\BuildsStripeObjects;

class SubscriptionHardeningTest extends TestCase
{
    use BuildsStripeObjects;
    use LazilyRefreshDatabase;

    private function plan(array $overrides = []): Plan
    {
        return Plan::create(array_merge([
            'name' => ['en' => 'Pro', 'default' => 'Pro'],
            'price' => '29.00',
            'yearly_price' => '290.00',
            'period' => 'month',
            'quotas' => ['traffic' => 1000],
            'stripe_price_id' => 'price_pro_month',
            'stripe_price_id_yearly' => 'price_pro_year',
            'is_free' => false,
            'is_public' => true,
            'is_active' => true,
            'sort_order' => 1,
        ], $overrides));
    }

    private function sync(): SyncSubscriptionFromStripe
    {
        $this->mock(StripeBilling::class);

        return app(SyncSubscriptionFromStripe::class);
    }

    #[Test]
    public function a_yearly_price_resolves_the_plan_and_marks_the_interval(): void
    {
        $space = Space::factory()->create();
        $plan = $this->plan();

        $pending = Subscription::create([
            'space_id' => $space->id,
            'plan_id' => $plan->id,
            'name' => 'Pro',
            'status' => 'pending',
            'quantity' => 1,
            'billing_interval' => 'year',
        ]);

        $synced = $this->sync()->fromStripe($this->stripeSubscription($pending, 'price_pro_year'));

        $this->assertSame($plan->id, $synced->plan_id);
        $this->assertSame('year', $synced->billing_interval);
        $this->assertSame('active', $synced->status);
    }

    #[Test]
    public function a_custom_quota_override_survives_a_same_plan_sync(): void
    {
        $space = Space::factory()->create();
        $plan = $this->plan();

        $subscription = Subscription::create([
            'space_id' => $space->id,
            'plan_id' => $plan->id,
            'name' => 'Pro',
            'status' => 'active',
            'stripe_subscription_id' => 'sub_777001',
            'quantity' => 1,
            'quotas' => ['traffic' => 999999], // subsidized deal
        ]);

        $synced = $this->sync()->fromStripe($this->stripeSubscription($subscription, 'price_pro_month'));

        $this->assertSame(['traffic' => 999999], $synced->quotas);
        $this->assertSame(['traffic' => 999999], $synced->effectiveQuotas());
    }

    #[Test]
    public function a_quota_override_is_dropped_when_the_plan_changes(): void
    {
        $space = Space::factory()->create();
        $this->plan();
        $other = $this->plan([
            'name' => ['en' => 'Scale', 'default' => 'Scale'],
            'stripe_price_id' => 'price_scale_month',
            'stripe_price_id_yearly' => null,
            'quotas' => ['traffic' => 5000],
            'sort_order' => 2,
        ]);

        $subscription = Subscription::create([
            'space_id' => $space->id,
            'plan_id' => $this->planIdByName('Pro'),
            'name' => 'Pro',
            'status' => 'active',
            'stripe_subscription_id' => 'sub_777001',
            'quantity' => 1,
            'quotas' => ['traffic' => 999999],
        ]);

        $synced = $this->sync()->fromStripe($this->stripeSubscription($subscription, 'price_scale_month'));

        $this->assertSame($other->id, $synced->plan_id);
        $this->assertNull($synced->quotas);
        $this->assertSame(['traffic' => 5000], $synced->effectiveQuotas());
    }

    #[Test]
    public function the_public_plan_list_hides_custom_plans(): void
    {
        $this->plan();
        $this->plan([
            'name' => ['en' => 'Agency Deal', 'default' => 'Agency Deal'],
            'is_public' => false,
            'stripe_price_id' => 'price_deal_month',
            'stripe_price_id_yearly' => null,
            'sort_order' => 3,
        ]);

        $response = $this->getJson('/mgmt/v1/plans');

        $response->assertOk();
        $names = collect($response->json('data'))->pluck('name')->all();
        $this->assertContains('Pro', $names);
        $this->assertNotContains('Agency Deal', $names);
    }

    #[Test]
    public function the_space_plan_list_includes_granted_custom_plans(): void
    {
        $space = Space::factory()->create();
        $user = User::factory()->create();
        $this->assignSpaceRole($space, $user, 'owner');

        $this->plan();
        $custom = $this->plan([
            'name' => ['en' => 'Agency Deal', 'default' => 'Agency Deal'],
            'is_public' => false,
            'stripe_price_id' => 'price_deal_month',
            'stripe_price_id_yearly' => null,
            'sort_order' => 3,
        ]);
        $ungranted = $this->plan([
            'name' => ['en' => 'Other Deal', 'default' => 'Other Deal'],
            'is_public' => false,
            'stripe_price_id' => 'price_other_month',
            'stripe_price_id_yearly' => null,
            'sort_order' => 4,
        ]);
        $custom->spaces()->attach($space->id);

        $response = $this->actingAs($user)->getJson("/mgmt/v1/spaces/{$space->id}/plans");

        $response->assertOk();
        $names = collect($response->json('data'))->pluck('name')->all();
        $this->assertContains('Pro', $names);
        $this->assertContains('Agency Deal', $names);
        $this->assertNotContains('Other Deal', $names);
    }

    #[Test]
    public function checkout_rejects_a_custom_plan_the_space_was_not_granted(): void
    {
        $space = Space::factory()->create();
        $user = User::factory()->create();
        $this->assignSpaceRole($space, $user, 'owner');

        $custom = $this->plan([
            'name' => ['en' => 'Agency Deal', 'default' => 'Agency Deal'],
            'is_public' => false,
            'sort_order' => 3,
        ]);

        $response = $this->actingAs($user)->postJson(
            "/mgmt/v1/spaces/{$space->id}/subscriptions/checkout",
            ['plan_id' => $custom->id],
        );

        $response->assertStatus(422);
    }

    #[Test]
    public function checkout_rejects_yearly_billing_on_a_monthly_only_plan(): void
    {
        $space = Space::factory()->create();
        $user = User::factory()->create();
        $this->assignSpaceRole($space, $user, 'owner');

        $plan = $this->plan(['yearly_price' => null, 'stripe_price_id_yearly' => null]);

        $response = $this->actingAs($user)->postJson(
            "/mgmt/v1/spaces/{$space->id}/subscriptions/checkout",
            ['plan_id' => $plan->id, 'interval' => 'year'],
        );

        $response->assertStatus(422);
    }

    #[Test]
    public function space_creation_rejects_a_non_public_plan(): void
    {
        $user = User::factory()->create();
        $team = Team::factory()->create();
        $this->assignTeamRole($team, $user, 'owner');
        $custom = $this->plan([
            'name' => ['en' => 'Agency Deal', 'default' => 'Agency Deal'],
            'is_public' => false,
        ]);

        $response = $this->actingAs($user)->postJson(route('mgmt.spaces.store'), [
            'name' => 'My Space',
            'slug' => 'my-space',
            'team_id' => $team->id,
            'plan_id' => $custom->id,
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('plan_id');
        $this->assertDatabaseMissing('spaces', ['slug' => 'my-space']);
    }

    #[Test]
    public function space_creation_rejects_a_yearly_interval_without_a_yearly_price(): void
    {
        config(['services.stripe.secret' => 'sk_test_123']);

        $user = User::factory()->create();
        $team = Team::factory()->create();
        $this->assignTeamRole($team, $user, 'owner');
        // yearly_price set (supportsYearly) but the yearly Stripe price is missing —
        // must NOT silently create an unpaid Active subscription.
        $plan = $this->plan(['stripe_price_id_yearly' => null]);

        $response = $this->actingAs($user)->postJson(route('mgmt.spaces.store'), [
            'name' => 'My Space',
            'slug' => 'my-space',
            'team_id' => $team->id,
            'plan_id' => $plan->id,
            'billing_interval' => 'year',
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('plan_id');
        $this->assertDatabaseMissing('spaces', ['slug' => 'my-space']);
    }

    #[Test]
    public function switching_to_free_during_cancellation_grace_keeps_the_paid_grace(): void
    {
        $space = Space::factory()->create();
        $user = User::factory()->create();
        $this->assignSpaceRole($space, $user, 'owner');

        $paid = $this->plan();
        $free = $this->plan([
            'name' => ['en' => 'Free', 'default' => 'Free'],
            'price' => '0.00',
            'yearly_price' => null,
            'stripe_price_id' => null,
            'stripe_price_id_yearly' => null,
            'is_free' => true,
            'sort_order' => 0,
        ]);

        Subscription::create([
            'space_id' => $space->id,
            'plan_id' => $paid->id,
            'name' => 'Pro',
            'status' => 'cancelled',
            'stripe_subscription_id' => 'sub_777001',
            'quantity' => 1,
            'ends_at' => now()->addWeeks(2),
        ]);

        $response = $this->actingAs($user)->postJson(
            "/mgmt/v1/spaces/{$space->id}/subscriptions/checkout",
            ['plan_id' => $free->id],
        );

        $response->assertOk()->assertJsonPath('scheduled', true);
        // No free subscription yet — reconciliation enrolls it once grace lapses.
        $this->assertNull($space->subscriptions()->where('plan_id', $free->id)->first());
    }

    #[Test]
    public function cancelling_a_terminal_subscription_survives_a_stripe_refusal(): void
    {
        $space = Space::factory()->create();
        $user = User::factory()->create();
        $this->assignSpaceRole($space, $user, 'owner');

        $plan = $this->plan();
        $subscription = Subscription::create([
            'space_id' => $space->id,
            'plan_id' => $plan->id,
            'name' => 'Pro',
            'status' => 'unpaid',
            'stripe_subscription_id' => 'sub_777001',
            'quantity' => 1,
            'renews_at' => now()->addMonth(),
        ]);

        $this->mock(StripeBilling::class, function (MockInterface $mock): void {
            $mock->shouldReceive('isConfigured')->andReturnTrue();
            $mock->shouldReceive('scheduleCancellation')->andThrow(
                InvalidRequestException::factory('A canceled subscription can only update its cancellation_details.', 400),
            );
        });

        $response = $this->actingAs($user)->postJson("/mgmt/v1/spaces/{$space->id}/subscriptions/cancel");

        $response->assertOk();
        $subscription->refresh();
        $this->assertSame('cancelled', $subscription->status);
        // Was not entitlement-granting (unpaid) — no grace window is granted.
        $this->assertTrue($subscription->ends_at->lte(now()));
    }

    #[Test]
    public function a_plan_change_does_not_mask_a_past_due_subscription_as_active(): void
    {
        $space = Space::factory()->create();
        $user = User::factory()->create();
        $this->assignSpaceRole($space, $user, 'owner');

        $this->plan();
        $other = $this->plan([
            'name' => ['en' => 'Scale', 'default' => 'Scale'],
            'stripe_price_id' => 'price_scale_month',
            'stripe_price_id_yearly' => null,
            'yearly_price' => null,
            'sort_order' => 2,
        ]);

        $subscription = Subscription::create([
            'space_id' => $space->id,
            'plan_id' => $this->planIdByName('Pro'),
            'name' => 'Pro',
            'status' => 'past_due',
            'stripe_subscription_id' => 'sub_777001',
            'quantity' => 1,
        ]);

        $remote = $this->stripeSubscription($subscription, 'price_scale_month', 'past_due');
        $this->mock(StripeBilling::class, function (MockInterface $mock) use ($remote): void {
            $mock->shouldReceive('isConfigured')->andReturnTrue();
            $mock->shouldReceive('changePrice')->with('sub_777001', 'price_scale_month')->andReturn($remote);
        });

        $response = $this->actingAs($user)->postJson(
            "/mgmt/v1/spaces/{$space->id}/subscriptions/checkout",
            ['plan_id' => $other->id],
        );

        $response->assertOk()->assertJsonPath('upgraded', true);
        $subscription->refresh();
        $this->assertSame($other->id, $subscription->plan_id);
        $this->assertSame('past_due', $subscription->status);
    }

    #[Test]
    public function an_abandoned_pending_checkout_can_be_discarded(): void
    {
        $space = Space::factory()->create();
        $user = User::factory()->create();
        $this->assignSpaceRole($space, $user, 'owner');

        $plan = $this->plan();
        $pending = Subscription::factory()->create([
            'space_id' => $space->id,
            'plan_id' => $plan->id,
            'status' => 'pending',
            'stripe_subscription_id' => null,
        ]);

        $this->actingAs($user)
            ->deleteJson("/mgmt/v1/spaces/{$space->id}/subscriptions/pending")
            ->assertStatus(204);

        $this->assertSame('expired', $pending->fresh()->status);
    }

    #[Test]
    public function discarding_leaves_a_pending_checkout_known_to_stripe_alone(): void
    {
        $space = Space::factory()->create();
        $user = User::factory()->create();
        $this->assignSpaceRole($space, $user, 'owner');

        // Mid-webhook: Stripe already created the subscription — it resolves on its own.
        $pending = Subscription::factory()->create([
            'space_id' => $space->id,
            'plan_id' => $this->plan()->id,
            'status' => 'pending',
            'stripe_subscription_id' => 'sub_888001',
        ]);

        $this->actingAs($user)
            ->deleteJson("/mgmt/v1/spaces/{$space->id}/subscriptions/pending")
            ->assertStatus(204);

        $this->assertSame('pending', $pending->fresh()->status);
    }

    #[Test]
    public function a_failed_plan_change_never_falls_back_to_a_second_checkout(): void
    {
        [$space, $user, $other] = $this->paidSpaceWithOtherPlan();

        $this->mock(StripeBilling::class, function (MockInterface $mock): void {
            $mock->shouldReceive('isConfigured')->andReturnTrue();
            $mock->shouldReceive('changePrice')->andThrow(ApiConnectionException::factory('Timeout'));
            $mock->shouldNotReceive('createCheckout');
        });

        $this->actingAs($user)
            ->postJson("/mgmt/v1/spaces/{$space->id}/subscriptions/checkout", ['plan_id' => $other->id])
            ->assertStatus(500);

        $this->assertSame(1, $space->subscriptions()->count());
    }

    #[Test]
    public function a_declined_plan_change_payment_keeps_the_old_plan(): void
    {
        [$space, $user, $other, $subscription] = $this->paidSpaceWithOtherPlan();

        // pending_if_incomplete: the price change waits for a payment that failed.
        $remote = $this->stripeSubscription($subscription, 'price_pro_month', overrides: [
            'pending_update' => ['subscription_items' => [['price' => ['id' => 'price_scale_month']]]],
        ]);
        $this->mock(StripeBilling::class, function (MockInterface $mock) use ($remote): void {
            $mock->shouldReceive('isConfigured')->andReturnTrue();
            $mock->shouldReceive('changePrice')->andReturn($remote);
        });

        $this->actingAs($user)
            ->postJson("/mgmt/v1/spaces/{$space->id}/subscriptions/checkout", ['plan_id' => $other->id])
            ->assertStatus(402);

        $this->assertSame($this->planIdByName('Pro'), $subscription->fresh()->plan_id);
    }

    /** @return array{0: Space, 1: User, 2: Plan, 3: Subscription} */
    private function paidSpaceWithOtherPlan(): array
    {
        config(['services.stripe.secret' => 'sk_test_123']);

        $space = Space::factory()->create();
        $user = User::factory()->create();
        $this->assignSpaceRole($space, $user, 'owner');

        $pro = $this->plan();
        $other = $this->plan([
            'name' => ['en' => 'Scale', 'default' => 'Scale'],
            'stripe_price_id' => 'price_scale_month',
            'stripe_price_id_yearly' => null,
            'yearly_price' => null,
            'sort_order' => 2,
        ]);

        $subscription = Subscription::create([
            'space_id' => $space->id,
            'plan_id' => $pro->id,
            'name' => 'Pro',
            'status' => 'active',
            'stripe_subscription_id' => 'sub_777001',
            'quantity' => 1,
        ]);

        return [$space, $user, $other, $subscription];
    }

    private function planIdByName(string $name): string
    {
        return Plan::whereJsonContains('name->default', $name)->firstOrFail()->id;
    }
}
