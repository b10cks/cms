<?php

namespace App\Console\Commands;

use App\Models\Management\Plan;
use App\Services\Stripe\StripeBilling;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class SetupPlansCommand extends Command
{
    protected $signature = 'plans:setup
        {--list : List existing plans and exit}
        {--link : Interactively link plans to their Stripe price ids}
        {--link-stripe : Link paid plans to the Stripe prices with lookup key b10cks_<plan>_<month|year>}
        {--self-hosted : Seed a single unlimited free plan instead of the SaaS tiers}
        {--force : Overwrite existing plan data with defaults}';

    protected $description = 'Bootstrap default plans and optionally link them to Stripe prices';

    /**
     * Default plan definitions.
     * quotas: traffic (bytes/mo), storage (bytes), aiCredit (USD spend/mo) — API requests are unlimited on every plan
     * aiCredit is the monthly OpenRouter spend cap in dollars for the space's key.
     * null quotas = unlimited tier. Adjust the dollar amounts to your real pricing.
     */
    private function defaultPlans(): array
    {
        $GB = 1024 * 1024 * 1024;
        $MB = 1024 * 1024;

        return [
            [
                'name' => ['en' => 'Free', 'de' => 'Kostenlos', 'default' => 'Free'],
                'description' => [
                    'en' => 'For personal projects and landing pages',
                    'de' => 'Für persönliche Projekte und Landing Pages',
                    'default' => 'For personal projects and landing pages',
                ],
                'features' => [
                    'en' => [
                        'Unlimited API requests',
                        '5 GB traffic (fair use)',
                        '500 MB asset storage',
                        'Unlimited blocks, content, users, languages',
                        '5,000 AI tokens / month',
                    ],
                    'de' => [
                        'Unbegrenzte API-Anfragen',
                        '5 GB Datenvolumen (Fair Use)',
                        '500 MB Asset-Speicher',
                        'Unbegrenzte Blocks, Inhalte, Nutzer, Sprachen',
                        '5.000 KI-Token / Monat',
                    ],
                    'default' => [
                        'Unlimited API requests',
                        '5 GB traffic (fair use)',
                        '500 MB asset storage',
                        'Unlimited blocks, content, users, languages',
                        '5,000 AI tokens / month',
                    ],
                ],
                'price' => '0.00',
                'period' => 'month',
                'quotas' => [
                    'traffic' => 5 * $GB,
                    'storage' => 500 * $MB,
                    'aiCredit' => 1.0,
                ],
                'is_free' => true,
                'sort_order' => 10,
            ],
            [
                'name' => ['en' => 'Essential', 'de' => 'Essential', 'default' => 'Essential'],
                'description' => [
                    'en' => 'For small teams',
                    'de' => 'Für kleine Teams',
                    'default' => 'For small teams',
                ],
                'features' => [
                    'en' => [
                        'Unlimited API requests',
                        '50 GB traffic (fair use)',
                        '5 GB asset storage',
                        'Unlimited blocks, content, users, languages',
                        '100,000 AI tokens / month',
                    ],
                    'de' => [
                        'Unbegrenzte API-Anfragen',
                        '50 GB Datenvolumen (Fair Use)',
                        '5 GB Asset-Speicher',
                        'Unbegrenzte Blocks, Inhalte, Nutzer, Sprachen',
                        '100.000 KI-Token / Monat',
                    ],
                    'default' => [
                        'Unlimited API requests',
                        '50 GB traffic (fair use)',
                        '5 GB asset storage',
                        'Unlimited blocks, content, users, languages',
                        '100,000 AI tokens / month',
                    ],
                ],
                'price' => '25.00',
                'yearly_price' => '250.00',
                'period' => 'month',
                'quotas' => [
                    'traffic' => 50 * $GB,
                    'storage' => 5 * $GB,
                    'aiCredit' => 5.0,
                ],
                'is_free' => false,
                'sort_order' => 20,
            ],
            [
                'name' => ['en' => 'Growth', 'de' => 'Growth', 'default' => 'Growth'],
                'description' => [
                    'en' => 'For growing businesses',
                    'de' => 'Für wachsende Unternehmen',
                    'default' => 'For growing businesses',
                ],
                'features' => [
                    'en' => [
                        'Unlimited API requests',
                        '250 GB traffic (fair use)',
                        '25 GB asset storage',
                        'Unlimited blocks, content, users, languages',
                        '500,000 AI tokens / month',
                        'Email support',
                    ],
                    'de' => [
                        'Unbegrenzte API-Anfragen',
                        '250 GB Datenvolumen (Fair Use)',
                        '25 GB Asset-Speicher',
                        'Unbegrenzte Blocks, Inhalte, Nutzer, Sprachen',
                        '500.000 KI-Token / Monat',
                        'E-Mail-Support',
                    ],
                    'default' => [
                        'Unlimited API requests',
                        '250 GB traffic (fair use)',
                        '25 GB asset storage',
                        'Unlimited blocks, content, users, languages',
                        '500,000 AI tokens / month',
                        'Email support',
                    ],
                ],
                'price' => '75.00',
                'yearly_price' => '750.00',
                'period' => 'month',
                'quotas' => [
                    'traffic' => 250 * $GB,
                    'storage' => 25 * $GB,
                    'aiCredit' => 15.0,
                ],
                'is_free' => false,
                'is_recommended' => true,
                'sort_order' => 30,
            ],
            [
                'name' => ['en' => 'Pro', 'de' => 'Pro', 'default' => 'Pro'],
                'description' => [
                    'en' => 'For professional teams',
                    'de' => 'Für professionelle Teams',
                    'default' => 'For professional teams',
                ],
                'features' => [
                    'en' => [
                        'Unlimited API requests',
                        '500 GB traffic (fair use)',
                        '50 GB asset storage',
                        'Unlimited blocks, content, users, languages',
                        '1,500,000 AI tokens / month',
                        '24-hour technical support',
                    ],
                    'de' => [
                        'Unbegrenzte API-Anfragen',
                        '500 GB Datenvolumen (Fair Use)',
                        '50 GB Asset-Speicher',
                        'Unbegrenzte Blocks, Inhalte, Nutzer, Sprachen',
                        '1.500.000 KI-Token / Monat',
                        '24h technischer Support',
                    ],
                    'default' => [
                        'Unlimited API requests',
                        '500 GB traffic (fair use)',
                        '50 GB asset storage',
                        'Unlimited blocks, content, users, languages',
                        '1,500,000 AI tokens / month',
                        '24-hour technical support',
                    ],
                ],
                'price' => '175.00',
                'yearly_price' => '1750.00',
                'period' => 'month',
                'quotas' => [
                    'traffic' => 500 * $GB,
                    'storage' => 50 * $GB,
                    'aiCredit' => 40.0,
                ],
                'is_free' => false,
                'sort_order' => 40,
            ],
            [
                'name' => ['en' => 'Scale', 'de' => 'Scale', 'default' => 'Scale'],
                'description' => [
                    'en' => 'For large organizations',
                    'de' => 'Für große Unternehmen',
                    'default' => 'For large organizations',
                ],
                'features' => [
                    'en' => [
                        'Unlimited API requests',
                        '1,000 GB traffic (fair use)',
                        '100 GB asset storage',
                        'Unlimited blocks, content, users, languages',
                        '10,000,000 AI tokens / month',
                        'Dedicated account manager',
                    ],
                    'de' => [
                        'Unbegrenzte API-Anfragen',
                        '1.000 GB Datenvolumen (Fair Use)',
                        '100 GB Asset-Speicher',
                        'Unbegrenzte Blocks, Inhalte, Nutzer, Sprachen',
                        '10.000.000 KI-Token / Monat',
                        'Dedizierter Account Manager',
                    ],
                    'default' => [
                        'Unlimited API requests',
                        '1,000 GB traffic (fair use)',
                        '100 GB asset storage',
                        'Unlimited blocks, content, users, languages',
                        '10,000,000 AI tokens / month',
                        'Dedicated account manager',
                    ],
                ],
                'price' => '350.00',
                'yearly_price' => '3500.00',
                'period' => 'month',
                'quotas' => [
                    'traffic' => 1000 * $GB,
                    'storage' => 100 * $GB,
                    'aiCredit' => 150.0,
                ],
                'is_free' => false,
                'sort_order' => 50,
            ],
            [
                'name' => ['en' => 'Enterprise', 'de' => 'Enterprise', 'default' => 'Enterprise'],
                'description' => [
                    'en' => 'Custom solution for large organisations',
                    'de' => 'Individuelle Lösung für große Unternehmen',
                    'default' => 'Custom solution for large organisations',
                ],
                'features' => [
                    'en' => [
                        'Unlimited API requests',
                        'Unlimited traffic',
                        'Unlimited asset storage',
                        'Unlimited blocks, content, users, languages',
                        'Unlimited AI tokens',
                        'SLA & dedicated support',
                        'Custom integrations',
                    ],
                    'de' => [
                        'Unbegrenzte API-Anfragen',
                        'Unbegrenztes Datenvolumen',
                        'Unbegrenzter Asset-Speicher',
                        'Unbegrenzte Blocks, Inhalte, Nutzer, Sprachen',
                        'Unbegrenzte KI-Token',
                        'SLA & dedizierter Support',
                        'Individuelle Integrationen',
                    ],
                    'default' => [
                        'Unlimited API requests',
                        'Unlimited traffic',
                        'Unlimited asset storage',
                        'Unlimited blocks, content, users, languages',
                        'Unlimited AI tokens',
                        'SLA & dedicated support',
                        'Custom integrations',
                    ],
                ],
                'price' => '0.00',
                'period' => 'month',
                'quotas' => null,
                'contact_url' => 'https://www.b10cks.com/contact',
                'is_free' => false,
                'sort_order' => 60,
            ],
        ];
    }

    public function handle(): int
    {
        if ($this->option('list')) {
            return $this->listPlans();
        }

        if ($this->option('self-hosted')) {
            $this->upsertSelfHostedPlan();
            $this->newLine();
            $this->listPlans();

            return 0;
        }

        $this->upsertDefaultPlans();

        if ($this->option('link')) {
            $this->linkToStripe();
        }

        if ($this->option('link-stripe') && ! $this->linkByLookupKey(app(StripeBilling::class))) {
            return 1;
        }

        $this->newLine();
        $this->listPlans();

        return 0;
    }

    private function upsertDefaultPlans(): void
    {
        $force = $this->option('force');
        $defaults = $this->defaultPlans();
        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($defaults as $data) {
            $nameDefault = $data['name']['default'];

            // Match by sort_order (stable identifier) or by default name
            $plan = Plan::where('sort_order', $data['sort_order'])->first()
                ?? Plan::whereJsonContains('name->default', $nameDefault)->first();

            if ($plan && ! $force) {
                $this->line("  <fg=gray>skip</>  {$nameDefault} (already exists, use --force to overwrite)");
                $skipped++;

                continue;
            }

            // --force resets the plan's content, never its Stripe prices.
            $plan = Plan::updateOrCreate(
                ['sort_order' => $data['sort_order']],
                array_merge($data, [
                    'stripe_price_id' => $plan?->stripe_price_id,
                    'stripe_price_id_yearly' => $plan?->stripe_price_id_yearly,
                    'is_active' => true,
                ])
            );

            if ($plan->wasRecentlyCreated) {
                $this->line("  <fg=green>create</> {$nameDefault}");
                $created++;
            } else {
                $this->line("  <fg=yellow>update</> {$nameDefault}");
                $updated++;
            }
        }

        $this->newLine();
        $this->info("Done: {$created} created, {$updated} updated, {$skipped} skipped.");
    }

    /**
     * Self-hosted installs run a single free plan; null quotas mean
     * unlimited everywhere quotas are consulted.
     */
    private function upsertSelfHostedPlan(): void
    {
        // Match by name, never by sort_order: on a database that already
        // carries the SaaS tiers this must not overwrite whichever plan
        // happens to sit at sort_order 10.
        $plan = Plan::whereJsonContains('name->default', 'Self-Hosted')->first();

        $attributes = [
            'sort_order' => 10,
            'name' => ['en' => 'Self-Hosted', 'de' => 'Self-Hosted', 'default' => 'Self-Hosted'],
            'description' => [
                'en' => 'Unlimited plan for this installation',
                'de' => 'Unlimitierter Plan für diese Installation',
                'default' => 'Unlimited plan for this installation',
            ],
            'features' => [
                'en' => ['Unlimited API requests, traffic, storage and users'],
                'de' => ['Unbegrenzte API-Anfragen, Datenvolumen, Speicher und Nutzer'],
                'default' => ['Unlimited API requests, traffic, storage and users'],
            ],
            'price' => '0.00',
            'period' => 'month',
            'quotas' => null,
            'contact_url' => null,
            'is_free' => true,
            'is_active' => true,
        ];

        if ($plan) {
            $plan->update($attributes);
            $this->line('  <fg=yellow>update</> Self-Hosted (unlimited)');
        } else {
            Plan::create($attributes);
            $this->line('  <fg=green>create</> Self-Hosted (unlimited)');
        }
    }

    private function linkToStripe(): void
    {
        $this->newLine();
        $this->line('<fg=cyan>Link plans to Stripe prices</>');
        $this->line('Leave blank to keep the current value, enter "-" to clear it. Find price ids at <fg=gray>dashboard.stripe.com/products</>.');
        $this->newLine();

        $paidPlans = Plan::where('is_free', false)->orderBy('sort_order')->get();

        if ($paidPlans->isEmpty()) {
            $this->warn('No paid plans found.');

            return;
        }

        foreach ($paidPlans as $plan) {
            $name = $plan->name['default'] ?? $plan->name['en'] ?? 'Plan';
            $this->line("<fg=white;options=bold>{$name}</> (€{$plan->price}/{$plan->period})");

            $updates = array_filter([
                'stripe_price_id' => $this->askPriceId('Monthly price', $plan->stripe_price_id),
                'stripe_price_id_yearly' => $this->askPriceId('Yearly price', $plan->stripe_price_id_yearly),
            ], fn (string|false|null $value): bool => $value !== false);

            if ($updates !== []) {
                $plan->update($updates);
                $this->line('  <fg=green>saved</>');
            } else {
                $this->line('  <fg=gray>no changes</>');
            }

            $this->newLine();
        }
    }

    /**
     * Non-interactive linking for deploys: each paid plan takes the prices
     * whose lookup keys follow its name, e.g. `b10cks_essential_month`.
     * A plan with no matching price keeps what it has.
     */
    private function linkByLookupKey(StripeBilling $stripe): bool
    {
        if (! $stripe->isConfigured()) {
            $this->error('STRIPE_SECRET is not set.');

            return false;
        }

        $plans = Plan::where('is_free', false)->orderBy('sort_order')->get()
            ->keyBy(fn (Plan $plan): string => 'b10cks_'.Str::slug($plan->name['default'] ?? $plan->name['en'] ?? '', '_'));

        $prices = $stripe->priceIdsByLookupKey(
            $plans->keys()->flatMap(fn (string $key): array => ["{$key}_month", "{$key}_year"])->all(),
        );

        $this->newLine();
        $this->line('<fg=cyan>Link plans to Stripe prices by lookup key</>');

        foreach ($plans as $key => $plan) {
            $updates = array_filter([
                'stripe_price_id' => $prices["{$key}_month"] ?? null,
                'stripe_price_id_yearly' => $prices["{$key}_year"] ?? null,
            ]);

            if ($updates === []) {
                $this->line("  <fg=gray>skip</> {$key}: no active prices");

                continue;
            }

            $plan->update($updates);
            $this->line("  <fg=green>link</> {$key}: ".implode(', ', $updates));
        }

        return true;
    }

    /** @return string|false|null A new price id, null to clear, false to keep. */
    private function askPriceId(string $label, ?string $current): string|false|null
    {
        $answer = trim((string) $this->ask("  {$label} [".($current ?? '-').']', ''));

        return match (true) {
            $answer === '' || $answer === $current => false,
            $answer === '-' => null,
            default => $answer,
        };
    }

    private function listPlans(): int
    {
        $plans = Plan::orderBy('sort_order')->get();

        if ($plans->isEmpty()) {
            $this->warn('No plans found. Run `php artisan plans:setup` to create defaults.');

            return 0;
        }

        $rows = $plans->map(fn (Plan $p) => [
            $p->id,
            $p->name['default'] ?? '-',
            $p->is_free ? 'free' : "€{$p->price}/{$p->period}",
            $p->is_active ? '<fg=green>active</>' : '<fg=gray>inactive</>',
            $p->stripe_price_id ?? '<fg=gray>-</>',
            $p->stripe_price_id_yearly ?? '<fg=gray>-</>',
        ])->toArray();

        $this->table(
            ['ID', 'Name', 'Price', 'Status', 'Stripe price (month)', 'Stripe price (year)'],
            $rows
        );

        return 0;
    }
}
