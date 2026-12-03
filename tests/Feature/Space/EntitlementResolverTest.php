<?php

use App\Exceptions\MissingFreePlanException;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\EntitlementResolver;

beforeEach(function () {
    $this->resolver = new EntitlementResolver;
});

/**
 * Write a subscription row for the given account.
 *
 * The subscription is written directly, because no billing capability exists
 * yet to produce one — the billing capability owns the Stripe webhook that
 * will. Writing the row exercises the resolver against the same shape the
 * webhook would produce.
 */
function writeSubscription(
    User $user,
    ?Plan $plan,
    string $status = 'active',
    ?string $endsAt = null,
    string $stripeId = 'sub_test',
): Subscription {
    return Subscription::query()->create([
        'user_id' => $user->getKey(),
        'type' => 'default',
        'stripe_id' => $stripeId,
        'stripe_status' => $status,
        'plan_id' => $plan?->getKey(),
        'ends_at' => $endsAt,
    ]);
}

it('resolves the plan of an active subscription', function () {
    $plan = Plan::factory()->create(['max_spaces' => 25]);
    $user = User::factory()->create();

    writeSubscription($user, $plan, 'active');

    expect($this->resolver->resolve($user)->getKey())->toBe($plan->getKey());
});

it('resolves the plan of a trialing subscription', function () {
    $plan = Plan::factory()->create(['max_spaces' => 25]);
    $user = User::factory()->create();

    writeSubscription($user, $plan, 'trialing');

    expect($this->resolver->resolve($user)->getKey())->toBe($plan->getKey());
});

it('resolves the free plan when the account has no subscription', function () {
    $free = Plan::factory()->free()->create();
    $user = User::factory()->create();

    expect($this->resolver->resolve($user)->getKey())->toBe($free->getKey());
});

it('resolves the free plan when the subscription names no plan', function () {
    $free = Plan::factory()->free()->create();
    $user = User::factory()->create();

    writeSubscription($user, null, 'active');

    expect($this->resolver->resolve($user)->getKey())->toBe($free->getKey());
});

it('resolves the free plan for a past due subscription', function () {
    $free = Plan::factory()->free()->create();
    $plan = Plan::factory()->create();
    $user = User::factory()->create();

    writeSubscription($user, $plan, 'past_due');

    expect($this->resolver->resolve($user)->getKey())->toBe($free->getKey());
});

it('resolves the free plan for an unpaid subscription', function () {
    $free = Plan::factory()->free()->create();
    $plan = Plan::factory()->create();
    $user = User::factory()->create();

    writeSubscription($user, $plan, 'unpaid');

    expect($this->resolver->resolve($user)->getKey())->toBe($free->getKey());
});

it('resolves the free plan for an incomplete subscription', function () {
    $free = Plan::factory()->free()->create();
    $plan = Plan::factory()->create();
    $user = User::factory()->create();

    writeSubscription($user, $plan, 'incomplete');

    expect($this->resolver->resolve($user)->getKey())->toBe($free->getKey());
});

it('resolves the free plan for a cancelled subscription', function () {
    $free = Plan::factory()->free()->create();
    $plan = Plan::factory()->create();
    $user = User::factory()->create();

    writeSubscription($user, $plan, 'canceled');

    expect($this->resolver->resolve($user)->getKey())->toBe($free->getKey());
});

it('resolves the free plan for an elapsed subscription', function () {
    $free = Plan::factory()->free()->create();
    $plan = Plan::factory()->create();
    $user = User::factory()->create();

    writeSubscription($user, $plan, 'active', now()->subDay()->toDateTimeString());

    expect($this->resolver->resolve($user)->getKey())->toBe($free->getKey());
});

it('resolves the plan of a subscription whose paid period has not ended', function () {
    $plan = Plan::factory()->create();
    $user = User::factory()->create();

    writeSubscription($user, $plan, 'active', now()->addDay()->toDateTimeString());

    expect($this->resolver->resolve($user)->getKey())->toBe($plan->getKey());
});

it('resolves the plan of a subscription with no end date', function () {
    $plan = Plan::factory()->create();
    $user = User::factory()->create();

    writeSubscription($user, $plan, 'active', null);

    expect($this->resolver->resolve($user)->getKey())->toBe($plan->getKey());
});

it('resolves the free plan when the subscription names a plan that no longer exists', function () {
    $free = Plan::factory()->free()->create();
    $plan = Plan::factory()->create();
    $user = User::factory()->create();

    writeSubscription($user, $plan, 'active');

    // The plan row is removed behind the subscription, so the reference no
    // longer resolves. The foreign key sets the reference to null on delete.
    $plan->delete();

    expect($this->resolver->resolve($user)->getKey())->toBe($free->getKey());
});

it('resolves the most restrictive plan when several subscriptions qualify', function () {
    $free = Plan::factory()->free()->create();
    $smaller = Plan::factory()->create(['max_spaces' => 5]);
    $larger = Plan::factory()->create(['max_spaces' => 25]);
    $user = User::factory()->create();

    writeSubscription($user, $smaller, 'active', null, 'sub_small');
    writeSubscription($user, $larger, 'trialing', null, 'sub_large');

    // The resolution is conservative: where more than one subscription
    // qualifies, the smallest space limit applies. The larger plan's capacity
    // is not granted, because the two entitlements are never combined.
    expect($this->resolver->resolve($user)->getKey())->toBe($smaller->getKey())
        ->and($larger->getKey())->not->toBe($free->getKey());
});

it('never combines the capacity of several qualifying subscriptions', function () {
    $smaller = Plan::factory()->create([
        'max_spaces' => 5,
        'max_testimonials_per_space' => 100,
    ]);
    $larger = Plan::factory()->create([
        'max_spaces' => 25,
        'max_testimonials_per_space' => 1000,
    ]);
    $user = User::factory()->create();

    writeSubscription($user, $smaller, 'active', null, 'sub_small');
    writeSubscription($user, $larger, 'trialing', null, 'sub_large');

    $resolved = $this->resolver->resolve($user);

    // The enforced limits are the limits of one plan, never their sum.
    expect($resolved->max_spaces)->toBe(5)
        ->and($resolved->max_testimonials_per_space)->toBe(100)
        ->and($resolved->max_spaces)->not->toBe(30)
        ->and($resolved->max_testimonials_per_space)->not->toBe(1100);
});

it('resolves deterministically when several qualifying plans share a space limit', function () {
    $first = Plan::factory()->create([
        'max_spaces' => 10,
        'max_testimonials_per_space' => 500,
    ]);
    $second = Plan::factory()->create([
        'max_spaces' => 10,
        'max_testimonials_per_space' => 500,
    ]);
    $user = User::factory()->create();

    writeSubscription($user, $first, 'active', null, 'sub_first');
    writeSubscription($user, $second, 'trialing', null, 'sub_second');

    // The same set of rows always resolves to the same plan.
    $resolved = $this->resolver->resolve($user);

    expect($resolved->getKey())->toBe($first->getKey())
        ->and($this->resolver->resolve($user)->getKey())->toBe($resolved->getKey());
});

it('prefers the smaller per-space limit when qualifying plans share a space limit', function () {
    $generousPerSpace = Plan::factory()->create([
        'max_spaces' => 10,
        'max_testimonials_per_space' => 1000,
    ]);
    $restrictivePerSpace = Plan::factory()->create([
        'max_spaces' => 10,
        'max_testimonials_per_space' => 100,
    ]);
    $user = User::factory()->create();

    writeSubscription($user, $generousPerSpace, 'active', null, 'sub_generous');
    writeSubscription($user, $restrictivePerSpace, 'trialing', null, 'sub_restrictive');

    expect($this->resolver->resolve($user)->getKey())->toBe($restrictivePerSpace->getKey());
});

it('does not let an ambiguous extra subscription increase the resolved limit', function () {
    $paid = Plan::factory()->create(['max_spaces' => 25]);
    $stale = Plan::factory()->create(['max_spaces' => 3]);
    $user = User::factory()->create();

    writeSubscription($user, $paid, 'active', null, 'sub_paid');

    // A second row that the billing layer has not yet reconciled must never
    // increase what the account holds.
    writeSubscription($user, $stale, 'active', null, 'sub_stale');

    expect($this->resolver->resolve($user)->max_spaces)->toBe(3);
});

it('fails clearly when the catalogue holds no free plan', function () {
    $user = User::factory()->create();

    expect(fn () => $this->resolver->resolve($user))
        ->toThrow(MissingFreePlanException::class);
});

it('reads no plan from a client supplied value', function () {
    $free = Plan::factory()->free()->create();
    $user = User::factory()->create();

    $resolved = $this->resolver->resolve($user);

    expect($resolved->getKey())->toBe($free->getKey())
        ->and($resolved->slug)->toBe('free');
});
