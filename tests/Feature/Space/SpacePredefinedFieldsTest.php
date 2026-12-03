<?php

use App\Enums\FieldLifecycle;
use App\Enums\FieldMode;
use App\Enums\FieldType;
use App\Models\Plan;
use App\Models\Space;
use App\Models\SpaceField;
use App\Models\User;
use App\Support\PredefinedFields;

beforeEach(function () {
    Plan::factory()->free()->create();

    $this->owner = User::factory()->create();
});

it('creates the six predefined fields with the space', function () {
    $this->actingAs($this->owner)->post(route('spaces.store'), ['title' => 'Acme']);

    $space = Space::query()->firstOrFail();

    expect($space->spaceFields()->count())->toBe(6);
});

it('creates the predefined fields with the canonical keys', function () {
    $this->actingAs($this->owner)->post(route('spaces.store'), ['title' => 'Acme']);

    $space = Space::query()->firstOrFail();

    $keys = $space->spaceFields()->orderBy('display_order')->pluck('field_key')->all();

    expect($keys)->toBe(['company', 'avatar', 'website', 'linkedin', 'twitter', 'other_social']);
});

it('creates the predefined fields with the canonical types', function () {
    $this->actingAs($this->owner)->post(route('spaces.store'), ['title' => 'Acme']);

    $space = Space::query()->firstOrFail();

    $types = $space->spaceFields()->pluck('field_type', 'field_key');

    expect($types['company'])->toBe(FieldType::ShortText)
        ->and($types['avatar'])->toBe(FieldType::Image)
        ->and($types['website'])->toBe(FieldType::Url)
        ->and($types['linkedin'])->toBe(FieldType::Url)
        ->and($types['twitter'])->toBe(FieldType::Url)
        ->and($types['other_social'])->toBe(FieldType::SocialProfile);
});

it('marks the predefined fields as predefined', function () {
    $this->actingAs($this->owner)->post(route('spaces.store'), ['title' => 'Acme']);

    $space = Space::query()->firstOrFail();

    expect($space->spaceFields()->where('is_predefined', false)->count())->toBe(0);
});

it('makes the predefined fields publicly displayable', function () {
    $this->actingAs($this->owner)->post(route('spaces.store'), ['title' => 'Acme']);

    $space = Space::query()->firstOrFail();

    expect($space->spaceFields()->where('is_public_displayable', false)->count())->toBe(0);
});

it('turns the collection of the predefined fields off', function () {
    $this->actingAs($this->owner)->post(route('spaces.store'), ['title' => 'Acme']);

    $space = Space::query()->firstOrFail();

    expect($space->spaceFields()->where('mode', '!=', FieldMode::Off)->count())->toBe(0);
});

it('creates the predefined fields as active', function () {
    $this->actingAs($this->owner)->post(route('spaces.store'), ['title' => 'Acme']);

    $space = Space::query()->firstOrFail();

    expect($space->spaceFields()->where('lifecycle', '!=', FieldLifecycle::Active)->count())->toBe(0);
});

it('orders the predefined fields sequentially', function () {
    $this->actingAs($this->owner)->post(route('spaces.store'), ['title' => 'Acme']);

    $space = Space::query()->firstOrFail();

    $orders = $space->spaceFields()->orderBy('display_order')->pluck('display_order')->all();

    expect($orders)->toBe([0, 1, 2, 3, 4, 5]);
});

it('creates no field definition for the mandatory core', function () {
    $this->actingAs($this->owner)->post(route('spaces.store'), ['title' => 'Acme']);

    $space = Space::query()->firstOrFail();

    $keys = $space->spaceFields()->pluck('field_key')->all();

    expect($keys)->not->toContain('name')
        ->and($keys)->not->toContain('email')
        ->and($keys)->not->toContain('testimonial')
        ->and($keys)->not->toContain('testimonial_text')
        ->and($keys)->not->toContain('body');
});

it('stores neither the space nor any field when the creation fails', function () {
    // A slug that is too long for the column makes the space write fail
    // after the transaction has opened.
    $response = $this->actingAs($this->owner)->post(route('spaces.store'), [
        'title' => 'Acme',
        'slug' => str_repeat('a', 121),
    ]);

    $response->assertSessionHasErrors('slug');

    expect(Space::query()->count())->toBe(0)
        ->and(SpaceField::query()->count())->toBe(0);
});

it('reads the predefined definitions from the shared production catalogue', function () {
    $this->actingAs($this->owner)->post(route('spaces.store'), ['title' => 'Acme']);

    $space = Space::query()->firstOrFail();

    $labels = $space->spaceFields()->pluck('label', 'field_key');

    foreach (PredefinedFields::DEFINITIONS as $definition) {
        expect($labels[$definition['key']])->toBe($definition['label']);
    }
});

it('gives the factory and the write path the same definitions', function () {
    $factorySpace = Space::factory()->withPredefinedFields()->create();

    $factoryKeys = $factorySpace->spaceFields()->orderBy('display_order')->pluck('field_key')->all();

    expect($factoryKeys)->toBe(PredefinedFields::keys());
});
