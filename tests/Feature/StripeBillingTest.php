<?php

use App\Enums\WebhookEventStatus;
use App\Models\Plan;
use App\Models\PlanStripePrice;
use App\Models\Space;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WebhookEvent;
use App\Services\EntitlementResolver;
use App\Services\StripeBillingGateway;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Plan::factory()->free()->create();
    $pro = Plan::factory()->create([
        'slug' => 'pro', 'name' => 'Pro', 'price_amount' => 999, 'currency' => 'usd',
        'max_spaces' => 25, 'max_testimonials_per_space' => 1000, 'stripe_price_id' => 'price_fixture',
    ]);
    PlanStripePrice::query()->create([
        'plan_id' => $pro->id, 'stripe_price_id' => 'price_fixture', 'price_amount' => 999,
        'currency' => 'usd', 'is_active' => true,
    ]);
    config([
        'testimonials.stripe.enabled' => false,
        'testimonials.stripe.pro_price_id' => 'price_fixture',
        'cashier.webhook.secret' => 'whsec_'.bin2hex(random_bytes(32)),
    ]);
});

/** @return array<string, mixed> */
function stripeSubscriptionFixture(User $owner, string $status = 'active', string $price = 'price_fixture'): array
{
    return [
        'id' => 'sub_fixture', 'customer' => $owner->getAttribute('stripe_id'), 'livemode' => false, 'status' => $status,
        'cancel_at_period_end' => false,
        'items' => ['data' => [[
            'id' => 'si_fixture', 'quantity' => 1,
            'current_period_start' => now()->timestamp, 'current_period_end' => now()->addMonth()->timestamp,
            'price' => ['id' => $price, 'product' => 'prod_fixture', 'livemode' => false, 'unit_amount' => 999,
                'currency' => 'usd', 'recurring' => ['interval' => 'month', 'interval_count' => 1]],
        ]]],
    ];
}

/** @param array<string, mixed> $object */
function signedStripeEvent(string $id, string $type, array $object, bool $live = false, bool $valid = true): TestResponse
{
    $payload = json_encode([
        'id' => $id, 'type' => $type, 'object' => 'event', 'livemode' => $live,
        'data' => ['object' => $object],
    ], JSON_THROW_ON_ERROR);
    $time = time();
    $secret = $valid ? config('cashier.webhook.secret') : bin2hex(random_bytes(32));
    $signature = 't='.$time.',v1='.hash_hmac('sha256', $time.'.'.$payload, $secret);

    return test()->call('POST', route('cashier.webhook'), [], [], [], [
        'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => $signature,
    ], $payload);
}

function stripeFixtureOwner(): User
{
    $owner = User::factory()->create();
    $owner->forceFill(['stripe_id' => 'cus_fixture'])->save();

    return $owner;
}

test('billing page derives plan and usage and cannot grant access from a Checkout return', function () {
    $owner = User::factory()->create();
    Space::factory()->for($owner)->archived()->create();
    Space::factory()->for($owner)->softDeleted()->create();
    $this->get(route('billing.index'))->assertRedirect(route('login'));
    $this->actingAs($owner)->get(route('billing.index', ['checkout' => 'returned']))
        ->assertInertia(fn (Assert $page) => $page->component('billing/index')
            ->where('currentPlan', 'free')->has('plans', 2)->where('usage.spaces', 1)
            ->where('usage.maxSpaces', 3)->where('checkoutEnabled', false)
            ->where('checkoutResult', 'returned'));
    $this->post(route('billing.checkout'))->assertSessionHasErrors('billing');
    $this->post(route('billing.portal'))->assertSessionHasErrors('billing');
});

test('Checkout and portal routes pass the authenticated owner and server-controlled plan to Stripe', function () {
    $owner = stripeFixtureOwner();
    $gateway = Mockery::mock(StripeBillingGateway::class);
    $gateway->shouldReceive('configured')->andReturn(true);
    $gateway->shouldReceive('checkout')->once()->withArgs(fn (User $user, Plan $plan) => $user->id === $owner->id && $plan->slug === 'pro')
        ->andReturn('https://checkout.stripe.com/fixture');
    $gateway->shouldReceive('portal')->once()->withArgs(fn (User $user) => $user->id === $owner->id)
        ->andReturn('https://billing.stripe.com/fixture');
    $this->app->instance(StripeBillingGateway::class, $gateway);
    $this->actingAs($owner)->post(route('billing.checkout'), ['plan' => 'free', 'customer' => 'cus_other'])->assertRedirect('https://checkout.stripe.com/fixture');
    $this->post(route('billing.portal'), ['customer' => 'cus_other'])->assertRedirect('https://billing.stripe.com/fixture');
    expect(app(EntitlementResolver::class)->resolve($owner)->slug)->toBe('free');
});

test('invalid webhook signatures and live events are rejected before persistence', function () {
    signedStripeEvent('evt_bad', 'customer.subscription.created', ['id' => 'sub_fixture', 'customer' => 'cus_fixture'], valid: false)->assertBadRequest();
    signedStripeEvent('evt_live', 'customer.subscription.created', ['id' => 'sub_fixture', 'customer' => 'cus_fixture'], live: true)->assertBadRequest();
    expect(WebhookEvent::query()->count())->toBe(0);
});

test('signed events synchronize authoritative Stripe state only once and store no raw customer details', function () {
    $owner = stripeFixtureOwner();
    $gateway = Mockery::mock(StripeBillingGateway::class);
    $gateway->shouldReceive('subscription')->once()->with('sub_fixture')->andReturn(stripeSubscriptionFixture($owner));
    $this->app->instance(StripeBillingGateway::class, $gateway);
    $object = ['id' => 'sub_fixture', 'customer' => 'cus_fixture', 'email' => 'private@example.com', 'client_secret' => 'ignored', 'status' => 'past_due'];
    signedStripeEvent('evt_created', 'customer.subscription.created', $object)->assertOk();
    signedStripeEvent('evt_created', 'customer.subscription.created', $object)->assertOk();
    expect(app(EntitlementResolver::class)->resolve($owner)->slug)->toBe('pro');
    $event = WebhookEvent::query()->firstOrFail();
    expect($event->status)->toBe(WebhookEventStatus::Processed)
        ->and($event->attempts)->toBe(1)
        ->and($event->payload)->toBe(['customer' => 'cus_fixture', 'subscription' => 'sub_fixture']);
    $subscription = Subscription::query()->firstOrFail();
    expect($subscription->stripe_status)->toBe('active')
        ->and($subscription->current_period_end)->not->toBeNull()
        ->and($subscription->items()->count())->toBe(1);
});

test('different out-of-order events use current status and downgrade without deleting data', function () {
    $owner = stripeFixtureOwner();
    $space = Space::factory()->for($owner)->create();
    $gateway = Mockery::mock(StripeBillingGateway::class);
    $gateway->shouldReceive('subscription')->with('sub_fixture')->andReturn(stripeSubscriptionFixture($owner), stripeSubscriptionFixture($owner, 'past_due'), stripeSubscriptionFixture($owner, 'canceled'));
    $this->app->instance(StripeBillingGateway::class, $gateway);
    signedStripeEvent('evt_checkout', 'checkout.session.completed', ['customer' => 'cus_fixture', 'subscription' => 'sub_fixture'])->assertOk();
    expect(app(EntitlementResolver::class)->resolve($owner)->slug)->toBe('pro');
    signedStripeEvent('evt_invoice', 'invoice.payment_failed', ['customer' => 'cus_fixture', 'parent' => ['subscription_details' => ['subscription' => 'sub_fixture']]])->assertOk();
    expect(app(EntitlementResolver::class)->resolve($owner)->slug)->toBe('free');
    signedStripeEvent('evt_old', 'customer.subscription.updated', ['customer' => 'cus_fixture', 'id' => 'sub_fixture', 'status' => 'active'])->assertOk();
    expect(Subscription::query()->firstOrFail()->stripe_status)->toBe('canceled')
        ->and(app(EntitlementResolver::class)->resolve($owner)->slug)->toBe('free');
    $this->assertDatabaseHas('spaces', ['id' => $space->id, 'deleted_at' => null]);
});

test('unmapped Stripe prices grant no paid entitlement', function () {
    $owner = stripeFixtureOwner();
    $gateway = Mockery::mock(StripeBillingGateway::class);
    $gateway->shouldReceive('subscription')->once()->andReturn(stripeSubscriptionFixture($owner, 'active', 'price_unmapped'));
    $this->app->instance(StripeBillingGateway::class, $gateway);
    signedStripeEvent('evt_unknown_price', 'customer.subscription.created', ['id' => 'sub_fixture', 'customer' => 'cus_fixture'])->assertOk();
    expect(Subscription::query()->firstOrFail()->plan_id)->toBeNull()
        ->and(app(EntitlementResolver::class)->resolve($owner)->slug)->toBe('free');
});

test('failed webhook processing is durable and retries without granting access early', function () {
    $owner = stripeFixtureOwner();
    $gateway = Mockery::mock(StripeBillingGateway::class);
    $gateway->shouldReceive('subscription')->once()->andThrow(new RuntimeException('Sensitive upstream detail'));
    $gateway->shouldReceive('subscription')->once()->andReturn(stripeSubscriptionFixture($owner));
    $this->app->instance(StripeBillingGateway::class, $gateway);
    signedStripeEvent('evt_retry', 'invoice.payment_succeeded', ['customer' => 'cus_fixture', 'subscription' => 'sub_fixture'])->assertStatus(503);
    $event = WebhookEvent::query()->firstOrFail();
    expect($event->status)->toBe(WebhookEventStatus::Failed)
        ->and($event->last_error)->toBe(RuntimeException::class)
        ->and(app(EntitlementResolver::class)->resolve($owner)->slug)->toBe('free');
    $this->artisan('testimonials:maintain-webhooks')->assertSuccessful();
    expect($event->fresh()->status)->toBe(WebhookEventStatus::Processed)
        ->and($event->fresh()->attempts)->toBe(2)
        ->and(app(EntitlementResolver::class)->resolve($owner)->slug)->toBe('pro');
});

test('maintenance recovers abandoned claims and prunes only successful old payloads', function () {
    $owner = stripeFixtureOwner();
    $gateway = Mockery::mock(StripeBillingGateway::class);
    $gateway->shouldReceive('subscription')->once()->andReturn(stripeSubscriptionFixture($owner));
    $this->app->instance(StripeBillingGateway::class, $gateway);
    $stale = WebhookEvent::factory()->create([
        'status' => WebhookEventStatus::Processing, 'attempts' => 1,
        'payload' => ['customer' => 'cus_fixture', 'subscription' => 'sub_fixture'],
    ]);
    $stale->forceFill(['updated_at' => now()->subHour()])->saveQuietly();
    $old = WebhookEvent::factory()->processed()->create(['processed_at' => now()->subDays(31)]);
    $recent = WebhookEvent::factory()->processed()->create();
    $this->artisan('testimonials:maintain-webhooks')->assertSuccessful();
    expect($stale->fresh()->status)->toBe(WebhookEventStatus::Processed)
        ->and($stale->fresh()->attempts)->toBe(2)
        ->and($old->fresh()->payload)->toBeNull()
        ->and($recent->fresh()->payload)->not->toBeNull();
});

test('a cancelled renewal preserves valid paid access through its current period', function () {
    $owner = stripeFixtureOwner();
    $state = stripeSubscriptionFixture($owner);
    $state['cancel_at_period_end'] = true;
    $gateway = Mockery::mock(StripeBillingGateway::class);
    $gateway->shouldReceive('subscription')->once()->andReturn($state);
    $this->app->instance(StripeBillingGateway::class, $gateway);
    signedStripeEvent('evt_cancel_at_end', 'customer.subscription.updated', ['id' => 'sub_fixture', 'customer' => 'cus_fixture'])->assertOk();
    expect(app(EntitlementResolver::class)->resolve($owner)->slug)->toBe('pro');
    $this->travel(2)->months();
    expect(app(EntitlementResolver::class)->resolve($owner)->slug)->toBe('free');
});
