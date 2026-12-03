<?php

use App\Models\Plan;
use App\Models\Space;
use App\Models\SpaceField;
use App\Models\User;

beforeEach(function () {
    Plan::factory()->free()->create();

    $this->owner = User::factory()->create();
    $this->space = Space::factory()->for($this->owner)->withPredefinedFields()->create([
        'title' => 'Acme Testimonials',
        'subtitle' => 'What our customers say',
        'prompt' => 'Tell us about your experience',
        'slug' => 'acme-testimonials',
    ]);
});

it('updates the editable attributes', function () {
    $response = $this->actingAs($this->owner)->patch(route('spaces.update', $this->space), [
        'title' => 'Renamed Space',
        'subtitle' => 'A new subtitle',
        'prompt' => 'A new prompt',
        'slug' => 'renamed-space',
    ]);

    $response->assertSessionHasNoErrors();
    $response->assertRedirect(route('spaces.index'));

    $space = $this->space->fresh();

    expect($space->title)->toBe('Renamed Space')
        ->and($space->subtitle)->toBe('A new subtitle')
        ->and($space->prompt)->toBe('A new prompt')
        ->and($space->slug)->toBe('renamed-space');
});

it('leaves the public identifier unchanged', function () {
    $publicId = $this->space->public_id;

    $this->actingAs($this->owner)->patch(route('spaces.update', $this->space), [
        'title' => 'Renamed Space',
        'slug' => 'renamed-space',
    ]);

    expect($this->space->fresh()->public_id)->toBe($publicId);
});

it('does not change the respondent field definitions', function () {
    $before = $this->space->spaceFields()->orderBy('display_order')
        ->get(['field_key', 'label', 'field_type', 'mode', 'display_order', 'is_public_displayable'])
        ->toArray();

    $this->actingAs($this->owner)->patch(route('spaces.update', $this->space), [
        'title' => 'Renamed Space',
        'slug' => 'renamed-space',
    ]);

    $after = $this->space->fresh()->spaceFields()->orderBy('display_order')
        ->get(['field_key', 'label', 'field_type', 'mode', 'display_order', 'is_public_displayable'])
        ->toArray();

    expect($after)->toBe($before);
});

it('does not duplicate the respondent field definitions', function () {
    $this->actingAs($this->owner)->patch(route('spaces.update', $this->space), [
        'title' => 'Renamed Space',
        'slug' => 'renamed-space',
    ]);

    expect(SpaceField::query()->where('space_id', $this->space->getKey())->count())->toBe(6);
});

it('rejects an edit that removes the title', function () {
    $response = $this->actingAs($this->owner)->patch(route('spaces.update', $this->space), [
        'title' => '',
        'slug' => 'acme-testimonials',
    ]);

    $response->assertSessionHasErrors('title');
    $response->assertRedirect();

    expect($this->space->fresh()->title)->toBe('Acme Testimonials');
});

it('rejects an edit that clears the slug', function () {
    $response = $this->actingAs($this->owner)->patch(route('spaces.update', $this->space), [
        'title' => 'Renamed Space',
        'slug' => '',
    ]);

    $response->assertSessionHasErrors('slug');
    $response->assertRedirect();

    expect($this->space->fresh()->slug)->toBe('acme-testimonials');
});

it('clears the subtitle and the prompt when they are removed', function () {
    $this->actingAs($this->owner)->patch(route('spaces.update', $this->space), [
        'title' => 'Renamed Space',
        'subtitle' => '',
        'prompt' => '',
        'slug' => 'acme-testimonials',
    ]);

    $space = $this->space->fresh();

    expect($space->subtitle)->toBeNull()
        ->and($space->prompt)->toBeNull();
});

it('shows the edit form for the owner', function () {
    $response = $this->actingAs($this->owner)->get(route('spaces.edit', $this->space));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('spaces/edit')
        ->where('space.title', 'Acme Testimonials')
        ->where('space.slug', 'acme-testimonials')
    );
});

it('rejects an edit that claims a slug held by another space', function () {
    $other = User::factory()->create();
    $otherSpace = Space::factory()->for($other)->create(['slug' => 'their-slug']);

    $response = $this->actingAs($this->owner)->patch(route('spaces.update', $this->space), [
        'title' => 'Renamed Space',
        'slug' => 'their-slug',
    ]);

    $response->assertSessionHasErrors('slug');

    expect($this->space->fresh()->slug)->toBe('acme-testimonials')
        ->and($otherSpace->fresh()->slug)->toBe('their-slug');
});

it('rejects an edit that claims a reserved slug', function () {
    $response = $this->actingAs($this->owner)->patch(route('spaces.update', $this->space), [
        'title' => 'Renamed Space',
        'slug' => 'dashboard',
    ]);

    $response->assertSessionHasErrors('slug');

    expect($this->space->fresh()->slug)->toBe('acme-testimonials');
});
