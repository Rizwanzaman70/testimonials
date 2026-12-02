<?php

namespace Database\Factories;

use App\Enums\BillingInterval;
use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->word(),
            'slug' => fake()->unique()->regexify('[a-z0-9]{8,16}'),
            'price_amount' => fake()->numberBetween(0, 9999),
            'currency' => 'usd',
            'billing_interval' => BillingInterval::Month,
            'max_spaces' => fake()->numberBetween(1, 25),
            'max_testimonials_per_space' => fake()->numberBetween(1, 1000),
            'stripe_price_id' => null,
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the plan is the free tier.
     */
    public function free(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Free',
            'slug' => 'free',
            'price_amount' => 0,
            'max_spaces' => 3,
            'max_testimonials_per_space' => 100,
            'stripe_price_id' => null,
        ]);
    }

    /**
     * Indicate that the plan has been retired.
     */
    public function retired(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
