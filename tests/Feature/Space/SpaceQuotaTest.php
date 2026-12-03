<?php

use App\Models\Plan;
use App\Models\Space;
use App\Models\Subscription;
use App\Models\User;

beforeEach(function () {
    $this->free = Plan::factory()->free()->create();
    $this->owner = User::factory()->create();
});

/**
 * Give the account a qualifying subscription on the given plan.
 */
function subscribeTo(User $user, Plan $plan): void
{
    Subscription::query()->create([
        'user_id' => $user->getKey(),
        'type' => 'default',
        'stripe_id' => 'sub_'.uniqid(),
        'stripe_status' => 'active',
        'plan_id' => $plan->getKey(),
    ]);
}

it('creates a space within the limit', function () {
    Space::factory()->for($this->owner)->count(2)->create();

    $response = $this->actingAs($this->owner)->post(route('spaces.store'), ['title' => 'Acme']);

    $response->assertSessionHasNoErrors();

    expect(Space::query()->where('user_id', $this->owner->getKey())->count())->toBe(3);
});

it('creates a space at exactly the limit', function () {
    Space::factory()->for($this->owner)->count(2)->create();

    $response = $this->actingAs($this->owner)->post(route('spaces.store'), ['title' => 'Acme']);

    $response->assertSessionHasNoErrors();
    $response->assertRedirect();

    expect(Space::query()->where('user_id', $this->owner->getKey())->count())->toBe(3);
});

it('refuses a space beyond the limit and stores nothing', function () {
    Space::factory()->for($this->owner)->count(3)->create();

    $response = $this->actingAs($this->owner)->post(route('spaces.store'), ['title' => 'Acme']);

    $response->assertRedirect();
    $response->assertSessionHasErrors();

    expect(Space::query()->where('user_id', $this->owner->getKey())->count())->toBe(3);
});

it('states that the existing spaces and testimonials are unaffected when it refuses', function () {
    Space::factory()->for($this->owner)->count(3)->create();

    $response = $this->actingAs($this->owner)->post(route('spaces.store'), ['title' => 'Acme']);

    $response->assertSessionHasErrors();

    $errors = session('errors')->getBag('default');

    expect($errors->first())->toContain('unaffected');
});

it('does not count a deleted space toward the limit', function () {
    Space::factory()->for($this->owner)->count(2)->create();
    Space::factory()->for($this->owner)->softDeleted()->create();

    $response = $this->actingAs($this->owner)->post(route('spaces.store'), ['title' => 'Acme']);

    $response->assertSessionHasNoErrors();

    expect(Space::query()->where('user_id', $this->owner->getKey())->count())->toBe(3);
});

it('counts an archived space toward the limit', function () {
    Space::factory()->for($this->owner)->archived()->create();
    Space::factory()->for($this->owner)->count(2)->create();

    $response = $this->actingAs($this->owner)->post(route('spaces.store'), ['title' => 'Acme']);

    $response->assertSessionHasErrors();

    expect(Space::query()->where('user_id', $this->owner->getKey())->count())->toBe(3);
});

it('allows a pro subscriber up to the pro limit', function () {
    $pro = Plan::factory()->create(['name' => 'Pro', 'max_spaces' => 25]);
    subscribeTo($this->owner, $pro);

    Space::factory()->for($this->owner)->count(24)->create();

    $response = $this->actingAs($this->owner)->post(route('spaces.store'), ['title' => 'Acme']);

    $response->assertSessionHasNoErrors();

    expect(Space::query()->where('user_id', $this->owner->getKey())->count())->toBe(25);
});

it('refuses a pro subscriber beyond the pro limit', function () {
    $pro = Plan::factory()->create(['name' => 'Pro', 'max_spaces' => 25]);
    subscribeTo($this->owner, $pro);

    Space::factory()->for($this->owner)->count(25)->create();

    $response = $this->actingAs($this->owner)->post(route('spaces.store'), ['title' => 'Acme']);

    $response->assertSessionHasErrors();

    expect(Space::query()->where('user_id', $this->owner->getKey())->count())->toBe(25);
});

it('refuses a free account at the free limit', function () {
    Space::factory()->for($this->owner)->count(3)->create();

    $response = $this->actingAs($this->owner)->post(route('spaces.store'), ['title' => 'Acme']);

    $response->assertSessionHasErrors();

    expect(Space::query()->where('user_id', $this->owner->getKey())->count())->toBe(3);
});

it('counts only the spaces of the owner toward the limit', function () {
    $other = User::factory()->create();
    Space::factory()->for($other)->count(3)->create();

    $response = $this->actingAs($this->owner)->post(route('spaces.store'), ['title' => 'Acme']);

    $response->assertSessionHasNoErrors();

    expect(Space::query()->where('user_id', $this->owner->getKey())->count())->toBe(1);
});

it('stores neither the space nor its fields when the limit refuses the creation', function () {
    Space::factory()->for($this->owner)->count(3)->create();

    $before = $this->owner->spaces()->with('spaceFields')->get()
        ->sum(fn (Space $space): int => $space->spaceFields->count());

    $this->actingAs($this->owner)->post(route('spaces.store'), ['title' => 'Acme']);

    $after = $this->owner->spaces()->with('spaceFields')->get()
        ->sum(fn (Space $space): int => $space->spaceFields->count());

    expect($after)->toBe($before);
});
