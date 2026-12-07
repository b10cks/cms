<?php

namespace Database\Factories\Management;

use App\Models\Management\Subscription;
use App\Models\Management\Space;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    protected $model = Subscription::class;

    public function definition(): array
    {
        return [
            'space_id' => Space::factory(),
            'name' => fake()->words(2, true),
            'stripe_subscription_id' => 'sub_'.fake()->unique()->bothify('????????????????'),
            'stripe_customer_id' => 'cus_'.fake()->bothify('??????????????'),
            'status' => fake()->randomElement(['active', 'cancelled', 'expired']),
            'quantity' => fake()->numberBetween(1, 5),
            'renews_at' => fake()->dateTimeBetween('+1 month', '+2 months'),
            'ends_at' => null,
            'trial_ends_at' => fake()->optional()->dateTimeBetween('+1 week', '+2 weeks'),
        ];
    }
}
