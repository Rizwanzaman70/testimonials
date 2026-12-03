<?php

use App\Models\Plan;
use App\Models\Space;
use App\Models\User;

beforeEach(function () {
    Plan::factory()->free()->create();

    $this->owner = User::factory()->create();
});

it('redirects a guest to the login page', function () {
    $response = $this->post(route('spaces.store'), ['title' => 'Acme']);

    $response->assertRedirect(route('login'));
});

it('redirects an unverified account to the verification notice', function () {
    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->post(route('spaces.store'), ['title' => 'Acme']);

    $response->assertRedirect(route('verification.notice'));
});

it('creates a space against its owner', function () {
    $response = $this->actingAs($this->owner)->post(route('spaces.store'), [
        'title' => 'Acme Testimonials',
        'subtitle' => 'What our customers say',
        'prompt' => 'Tell us about your experience',
    ]);

    $response->assertRedirect(route('spaces.edit', Space::query()->firstOrFail()));

    $space = Space::query()->firstOrFail();

    expect($space->user_id)->toBe($this->owner->getKey())
        ->and($space->title)->toBe('Acme Testimonials')
        ->and($space->subtitle)->toBe('What our customers say')
        ->and($space->prompt)->toBe('Tell us about your experience');
});

it('creates a space without a subtitle or a prompt', function () {
    $this->actingAs($this->owner)->post(route('spaces.store'), ['title' => 'Acme']);

    $space = Space::query()->firstOrFail();

    expect($space->subtitle)->toBeNull()
        ->and($space->prompt)->toBeNull();
});

it('rejects a space without a title', function () {
    $response = $this->actingAs($this->owner)->post(route('spaces.store'), [
        'subtitle' => 'No title here',
    ]);

    $response->assertSessionHasErrors('title');
    $response->assertRedirect();

    expect(Space::query()->count())->toBe(0);
});

it('generates the public identifier of the created space', function () {
    $this->actingAs($this->owner)->post(route('spaces.store'), ['title' => 'Acme']);

    $space = Space::query()->firstOrFail();

    expect($space->public_id)->not->toBeEmpty()
        ->and($space->public_id)->toHaveLength(26);
});

it('discards a supplied public identifier', function () {
    $this->actingAs($this->owner)->post(route('spaces.store'), [
        'title' => 'Acme',
        'public_id' => 'SUPPLIEDBYTHEOWNER00000',
    ]);

    $space = Space::query()->firstOrFail();

    expect($space->public_id)->not->toBe('SUPPLIEDBYTHEOWNER00000')
        ->and($space->public_id)->toHaveLength(26);
});

it('assigns a slug to the created space', function () {
    $this->actingAs($this->owner)->post(route('spaces.store'), ['title' => 'Acme Testimonials']);

    $space = Space::query()->firstOrFail();

    expect($space->slug)->toBe('acme-testimonials');
});

it('keeps a supplied slug', function () {
    $this->actingAs($this->owner)->post(route('spaces.store'), [
        'title' => 'Acme Testimonials',
        'slug' => 'my-own-address',
    ]);

    expect(Space::query()->firstOrFail()->slug)->toBe('my-own-address');
});

it('redirects to the edit form of the created space', function () {
    $response = $this->actingAs($this->owner)->post(route('spaces.store'), ['title' => 'Acme']);

    $response->assertRedirect(route('spaces.edit', Space::query()->firstOrFail()));
});

it('creates the space against no other account', function () {
    $other = User::factory()->create();

    $this->actingAs($this->owner)->post(route('spaces.store'), ['title' => 'Acme']);

    expect(Space::query()->where('user_id', $other->getKey())->count())->toBe(0)
        ->and(Space::query()->where('user_id', $this->owner->getKey())->count())->toBe(1);
});
