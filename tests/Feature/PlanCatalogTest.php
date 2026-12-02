<?php

use App\Models\Plan;
use App\Models\PlanStripePrice;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;

it('creates the plans table with the documented columns', function () {
    expect(Schema::hasTable('plans'))->toBeTrue();

    foreach ([
        'id',
        'name',
        'slug',
        'price_amount',
        'currency',
        'billing_interval',
        'max_spaces',
        'max_testimonials_per_space',
        'stripe_price_id',
        'is_active',
        'created_at',
        'updated_at',
    ] as $column) {
        expect(Schema::hasColumn('plans', $column))->toBeTrue();
    }
});

it('indexes the plans slug uniquely and the stripe price and availability flags', function () {
    $indexes = collect(Schema::getIndexes('plans'))->keyBy('name');

    expect($indexes)->toHaveKey('plans_slug_unique')
        ->and($indexes['plans_slug_unique']['unique'])->toBeTrue()
        ->and($indexes['plans_slug_unique']['columns'])->toBe(['slug'])
        ->and($indexes)->toHaveKey('plans_stripe_price_id_index')
        ->and($indexes)->toHaveKey('plans_is_active_index');
});

it('defaults a plan to being active', function () {
    $plan = Plan::factory()->create();

    expect($plan->fresh()->is_active)->toBeTrue();

    $columns = collect(Schema::getColumns('plans'))->keyBy('name');

    expect($columns['is_active']['default'])->toBe('1')
        ->and($columns['is_active']['nullable'])->toBeFalse();
});

it('rejects a duplicate plan slug', function () {
    Plan::factory()->create(['slug' => 'free']);

    expect(fn () => Plan::factory()->create(['slug' => 'free']))
        ->toThrow(QueryException::class);
});

it('creates the plan stripe prices table with the documented columns', function () {
    expect(Schema::hasTable('plan_stripe_prices'))->toBeTrue();

    foreach ([
        'id',
        'plan_id',
        'stripe_price_id',
        'price_amount',
        'currency',
        'is_active',
        'created_at',
        'updated_at',
    ] as $column) {
        expect(Schema::hasColumn('plan_stripe_prices', $column))->toBeTrue();
    }
});

it('indexes the plan stripe price identifier uniquely', function () {
    $indexes = collect(Schema::getIndexes('plan_stripe_prices'))->keyBy('name');

    expect($indexes)->toHaveKey('plan_stripe_prices_stripe_price_id_unique')
        ->and($indexes['plan_stripe_prices_stripe_price_id_unique']['unique'])->toBeTrue();
});

it('rejects a duplicate stripe price identifier', function () {
    $plan = Plan::factory()->create();
    PlanStripePrice::factory()->create([
        'plan_id' => $plan->id,
        'stripe_price_id' => 'price_duplicate',
    ]);

    expect(fn () => PlanStripePrice::factory()->create([
        'plan_id' => $plan->id,
        'stripe_price_id' => 'price_duplicate',
    ]))->toThrow(QueryException::class);
});

it('refuses to delete a plan whose price mapping still exists', function () {
    $plan = Plan::factory()->create();
    PlanStripePrice::factory()->create(['plan_id' => $plan->id]);

    expect(fn () => $plan->delete())->toThrow(QueryException::class);
});

it('retains the price mapping when its plan is retired rather than deleted', function () {
    $plan = Plan::factory()->create();
    $mapping = PlanStripePrice::factory()->create(['plan_id' => $plan->id]);

    $plan->update(['is_active' => false]);

    expect($plan->fresh()->is_active)->toBeFalse()
        ->and($mapping->fresh())->not->toBeNull()
        ->and($mapping->fresh()->plan->is($plan))->toBeTrue();
});

it('adds the plan and period columns to the subscriptions table without removing the cashier columns', function () {
    foreach ([
        'plan_id',
        'current_period_start',
        'current_period_end',
    ] as $column) {
        expect(Schema::hasColumn('subscriptions', $column))->toBeTrue();
    }

    foreach ([
        'id',
        'user_id',
        'type',
        'stripe_id',
        'stripe_status',
        'stripe_price',
        'quantity',
        'trial_ends_at',
        'ends_at',
        'created_at',
        'updated_at',
    ] as $column) {
        expect(Schema::hasColumn('subscriptions', $column))->toBeTrue();
    }
});

it('nulls a subscription plan reference when the plan is removed', function () {
    $plan = Plan::factory()->create();

    $subscription = new Subscription;
    $subscription->forceFill([
        'user_id' => User::factory()->create()->id,
        'type' => 'default',
        'stripe_id' => 'sub_plan_null',
        'stripe_status' => 'active',
        'plan_id' => $plan->id,
    ])->save();

    $plan->delete();

    expect($subscription->fresh()->plan_id)->toBeNull();
});
