<?php

namespace Tests\Feature\Console;

use App\Console\Commands\SetupPlansCommand;
use App\Models\Management\Plan;
use App\Services\Stripe\StripeBilling;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

#[CoversClass(SetupPlansCommand::class)]
class SetupPlansStripeLinkTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_links_paid_plans_to_prices_by_lookup_key(): void
    {
        $this->mock(StripeBilling::class, function (MockInterface $mock): void {
            $mock->shouldReceive('isConfigured')->andReturnTrue();
            $mock->shouldReceive('priceIdsByLookupKey')
                ->withArgs(fn (array $keys): bool => \in_array('b10cks_essential_month', $keys, true) && \in_array('b10cks_scale_year', $keys, true))
                ->andReturn([
                    'b10cks_essential_month' => 'price_ess_m',
                    'b10cks_essential_year' => 'price_ess_y',
                    'b10cks_growth_month' => 'price_gro_m',
                ]);
        });

        $this->artisan('plans:setup', ['--link-stripe' => true])->assertSuccessful();

        $essential = Plan::whereJsonContains('name->default', 'Essential')->sole();
        $this->assertSame('price_ess_m', $essential->stripe_price_id);
        $this->assertSame('price_ess_y', $essential->stripe_price_id_yearly);

        $growth = Plan::whereJsonContains('name->default', 'Growth')->sole();
        $this->assertSame('price_gro_m', $growth->stripe_price_id);
        $this->assertNull($growth->stripe_price_id_yearly);

        $this->assertNull(Plan::whereJsonContains('name->default', 'Scale')->sole()->stripe_price_id);
    }

    #[Test]
    public function it_fails_without_a_stripe_key(): void
    {
        config(['services.stripe.secret' => null]);

        $this->artisan('plans:setup', ['--link-stripe' => true])->assertFailed();
    }
}
