<?php

use App\Enums\BillingInterval;
use App\Models\Plan;
use App\Models\PlanStripePrice;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\PlanSeeder;

it('resolves a seeded plan with its enum cast', function () {
    $this->seed(PlanSeeder::class);

    $plan = Plan::query()->where('slug', 'pro')->sole();

    expect($plan->billing_interval)->toBeInstanceOf(BillingInterval::class)
        ->and($plan->billing_interval)->toBe(BillingInterval::Month)
        ->and($plan->is_active)->toBeTrue()
        ->and($plan->price_amount)->toBe(999);
});

it('resolves a stripe price mapping back to its plan', function () {
    $plan = Plan::factory()->create();
    $mapping = PlanStripePrice::factory()->create(['plan_id' => $plan->id]);

    expect($mapping->plan->is($plan))->toBeTrue()
        ->and($plan->planStripePrices()->count())->toBe(1);
});

it('keeps the price mapping snapshot independent of the plan current price', function () {
    $plan = Plan::factory()->create(['price_amount' => 999]);
    $mapping = PlanStripePrice::factory()->create([
        'plan_id' => $plan->id,
        'price_amount' => 799,
    ]);

    $plan->update(['price_amount' => 1499]);

    expect($mapping->fresh()->price_amount)->toBe(799)
        ->and($plan->fresh()->price_amount)->toBe(1499);
});

it('resolves the subscriptions that reference a plan', function () {
    $plan = Plan::factory()->create();
    $user = User::factory()->create();

    $subscription = new Subscription;
    $subscription->forceFill([
        'user_id' => $user->id,
        'type' => 'default',
        'stripe_id' => 'sub_plan_relationship',
        'stripe_status' => 'active',
        'plan_id' => $plan->id,
    ])->save();

    expect($plan->subscriptions()->count())->toBe(1)
        ->and($plan->subscriptions()->first()->is($subscription))->toBeTrue()
        ->and($subscription->fresh()->plan->is($plan))->toBeTrue();
});

it('resolves the billing period columns on a subscription', function () {
    $plan = Plan::factory()->create();
    $user = User::factory()->create();

    $subscription = new Subscription;
    $subscription->forceFill([
        'user_id' => $user->id,
        'type' => 'default',
        'stripe_id' => 'sub_period',
        'stripe_status' => 'active',
        'plan_id' => $plan->id,
        'current_period_start' => now()->startOfMonth(),
        'current_period_end' => now()->endOfMonth(),
    ])->save();

    $fresh = $subscription->fresh();

    expect($fresh->current_period_start)->not->toBeNull()
        ->and($fresh->current_period_end)->not->toBeNull()
        ->and($fresh->current_period_start->toDateString())->toBe(now()->startOfMonth()->toDateString());
});
