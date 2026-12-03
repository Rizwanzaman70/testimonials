<?php

use App\Models\Plan;
use App\Models\Space;
use App\Models\User;

beforeEach(function () {
    Plan::factory()->free()->create();

    $this->owner = User::factory()->create();
    $this->other = User::factory()->create();
    $this->space = Space::factory()->for($this->owner)->create([
        'title' => 'Acme Testimonials',
        'slug' => 'acme-testimonials',
    ]);
});

it('lets the owner reach the edit form', function () {
    $response = $this->actingAs($this->owner)->get(route('spaces.edit', $this->space));

    $response->assertOk();
});

it('refuses another account the edit form', function () {
    $response = $this->actingAs($this->other)->get(route('spaces.edit', $this->space));

    $response->assertForbidden();
});

it('refuses another account the edit submission and leaves the space unchanged', function () {
    $response = $this->actingAs($this->other)->patch(route('spaces.update', $this->space), [
        'title' => 'Hijacked',
        'slug' => 'hijacked',
    ]);

    $response->assertForbidden();

    expect($this->space->fresh()->title)->toBe('Acme Testimonials')
        ->and($this->space->fresh()->slug)->toBe('acme-testimonials');
});

it('refuses another account the deletion of the space', function () {
    // The delete route belongs to the space lifecycle capability, which has
    // not landed, so the authorisation is exercised against the policy
    // directly rather than through a route.
    $authorised = Gate::forUser($this->other)->allows('delete', $this->space);

    expect($authorised)->toBeFalse()
        ->and($this->space->fresh())->not->toBeNull()
        ->and(Space::query()->count())->toBe(1);
});

it('refuses a guest the edit form', function () {
    $response = $this->get(route('spaces.edit', $this->space));

    $response->assertRedirect(route('login'));
});

it('refuses a guest the edit submission', function () {
    $response = $this->patch(route('spaces.update', $this->space), [
        'title' => 'Hijacked',
        'slug' => 'hijacked',
    ]);

    $response->assertRedirect(route('login'));

    expect($this->space->fresh()->title)->toBe('Acme Testimonials');
});

it('keeps another account space out of the index', function () {
    $response = $this->actingAs($this->other)->get(route('spaces.index'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page->has('spaces', 0));
});

it('authorises the owner to view update and delete their own space', function () {
    expect(Gate::forUser($this->owner)->allows('view', $this->space))->toBeTrue()
        ->and(Gate::forUser($this->owner)->allows('update', $this->space))->toBeTrue()
        ->and(Gate::forUser($this->owner)->allows('delete', $this->space))->toBeTrue();
});

it('authorises no other account to view update or delete the space', function () {
    expect(Gate::forUser($this->other)->allows('view', $this->space))->toBeFalse()
        ->and(Gate::forUser($this->other)->allows('update', $this->space))->toBeFalse()
        ->and(Gate::forUser($this->other)->allows('delete', $this->space))->toBeFalse();
});
