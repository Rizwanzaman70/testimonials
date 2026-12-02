<?php

use App\Models\Plan;
use App\Models\PlanStripePrice;
use Database\Seeders\PlanSeeder;

it('seeds the free and pro plans with the expected values', function () {
    $this->seed(PlanSeeder::class);

    $free = Plan::query()->where('slug', 'free')->sole();
    $pro = Plan::query()->where('slug', 'pro')->sole();

    expect($free->name)->toBe('Free')
        ->and($free->price_amount)->toBe(0)
        ->and($free->currency)->toBe('usd')
        ->and($free->billing_interval->value)->toBe('month')
        ->and($free->max_spaces)->toBe(3)
        ->and($free->max_testimonials_per_space)->toBe(100)
        ->and($free->stripe_price_id)->toBeNull()
        ->and($free->is_active)->toBeTrue()
        ->and($pro->name)->toBe('Pro')
        ->and($pro->price_amount)->toBe(999)
        ->and($pro->currency)->toBe('usd')
        ->and($pro->billing_interval->value)->toBe('month')
        ->and($pro->max_spaces)->toBe(25)
        ->and($pro->max_testimonials_per_space)->toBe(1000)
        ->and($pro->is_active)->toBeTrue();
});

it('is idempotent and leaves exactly two plans when run twice', function () {
    $this->seed(PlanSeeder::class);
    $this->seed(PlanSeeder::class);

    expect(Plan::query()->count())->toBe(2);
});

it('does not reprice an existing plan', function () {
    $pro = Plan::factory()->create([
        'slug' => 'pro',
        'price_amount' => 1500,
        'currency' => 'eur',
    ]);

    $this->seed(PlanSeeder::class);

    expect($pro->fresh()->price_amount)->toBe(1500)
        ->and($pro->fresh()->currency)->toBe('eur');
});

it('does not repoint an active stripe price identifier', function () {
    $pro = Plan::factory()->create([
        'slug' => 'pro',
        'stripe_price_id' => 'price_live_existing',
    ]);

    $this->seed(PlanSeeder::class);

    expect($pro->fresh()->stripe_price_id)->toBe('price_live_existing');
});

it('does not overwrite an existing plan limits', function () {
    $pro = Plan::factory()->create([
        'slug' => 'pro',
        'max_spaces' => 99,
        'max_testimonials_per_space' => 9999,
    ]);

    $this->seed(PlanSeeder::class);

    expect($pro->fresh()->max_spaces)->toBe(99)
        ->and($pro->fresh()->max_testimonials_per_space)->toBe(9999);
});

it('does not overwrite an existing pro stripe price mapping with a different identifier', function () {
    $pro = Plan::factory()->create(['slug' => 'pro']);

    $existing = PlanStripePrice::factory()->create([
        'plan_id' => $pro->id,
        'stripe_price_id' => 'price_historical',
        'price_amount' => 799,
    ]);

    config()->set('testimonials.plans.pro.stripe_price_id', 'price_configured');

    $this->seed(PlanSeeder::class);

    expect(PlanStripePrice::query()->where('stripe_price_id', 'price_historical')->count())->toBe(1)
        ->and($existing->fresh()->price_amount)->toBe(799)
        ->and($existing->fresh()->plan_id)->toBe($pro->id);
});

it('records a configured stripe price mapping for a newly seeded plan', function () {
    config()->set('testimonials.plans.pro.stripe_price_id', 'price_configured');

    $this->seed(PlanSeeder::class);

    $pro = Plan::query()->where('slug', 'pro')->sole();

    $mapping = PlanStripePrice::query()->where('stripe_price_id', 'price_configured')->sole();

    expect($mapping->plan_id)->toBe($pro->id)
        ->and($mapping->price_amount)->toBe(999)
        ->and($mapping->currency)->toBe('usd')
        ->and($mapping->is_active)->toBeTrue();
});

it('does not create a second mapping for a stripe price identifier that is already recorded', function () {
    config()->set('testimonials.plans.pro.stripe_price_id', 'price_configured');

    $this->seed(PlanSeeder::class);
    $this->seed(PlanSeeder::class);

    expect(PlanStripePrice::query()->where('stripe_price_id', 'price_configured')->count())->toBe(1);
});
