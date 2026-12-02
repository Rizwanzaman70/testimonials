<?php

namespace Database\Factories;

use App\Models\Plan;
use App\Models\PlanStripePrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlanStripePrice>
 */
class PlanStripePriceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'plan_id' => Plan::factory(),
            'stripe_price_id' => 'price_'.fake()->unique()->bothify('??????####??'),
            'price_amount' => fake()->numberBetween(0, 9999),
            'currency' => 'usd',
            'is_active' => true,
        ];
    }
}
