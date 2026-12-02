<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\PlanStripePrice;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    /**
     * Seed the plan catalogue.
     *
     * The seeder owns the catalogue — which tiers exist and what they are
     * called. It deliberately does not own the billing configuration: the
     * live Stripe Price identifiers, the amount and the currency are decisions
     * a human confirms with Stripe, so an existing plan's pricing is never
     * overwritten here. Historical Stripe Price mappings are likewise left
     * intact.
     */
    public function run(): void
    {
        foreach ((array) config('testimonials.plans') as $definition) {
            $plan = Plan::query()->where('slug', $definition['slug'])->first();

            if ($plan === null) {
                $plan = Plan::query()->create([
                    'name' => $definition['name'],
                    'slug' => $definition['slug'],
                    'price_amount' => $definition['price_amount'],
                    'currency' => $definition['currency'],
                    'billing_interval' => $definition['billing_interval'],
                    'max_spaces' => $definition['max_spaces'],
                    'max_testimonials_per_space' => $definition['max_testimonials_per_space'],
                    'stripe_price_id' => $definition['stripe_price_id'],
                    'is_active' => true,
                ]);
            }

            $this->seedStripePrice($plan, $definition);
        }
    }

    /**
     * Record the Stripe Price mapping for a plan, when one is configured and
     * not already recorded.
     *
     * @param  array<string, mixed>  $definition
     */
    protected function seedStripePrice(Plan $plan, array $definition): void
    {
        $stripePriceId = $definition['stripe_price_id'] ?? null;

        if ($stripePriceId === null || $stripePriceId === '') {
            return;
        }

        $existing = PlanStripePrice::query()
            ->where('stripe_price_id', $stripePriceId)
            ->first();

        if ($existing !== null) {
            return;
        }

        PlanStripePrice::query()->create([
            'plan_id' => $plan->id,
            'stripe_price_id' => $stripePriceId,
            'price_amount' => $definition['price_amount'],
            'currency' => $definition['currency'],
            'is_active' => true,
        ]);
    }
}
