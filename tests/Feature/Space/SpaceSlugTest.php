<?php

use App\Actions\Space\CreateSpaceAction;
use App\Actions\Space\InitialisePredefinedFieldsAction;
use App\Actions\Space\UpdateSpaceAction;
use App\Models\Plan;
use App\Models\Space;
use App\Models\User;
use App\Services\SpaceQuotaGuard;
use App\Support\SpaceSlug;

/**
 * A create action that loses a race for its slug.
 *
 * Another account takes the slug after the request has already checked it for
 * uniqueness, so the write trips the database's unique constraint.
 */
class RacingCreateSpaceAction extends CreateSpaceAction
{
    public function execute(User $owner, array $attributes): Space
    {
        $other = User::factory()->create();
        Space::factory()->for($other)->create(['slug' => $attributes['slug']]);

        return parent::execute($owner, $attributes);
    }
}

/**
 * An update action that loses a race for its slug.
 */
class RacingUpdateSpaceAction extends UpdateSpaceAction
{
    public function execute(Space $space, array $attributes): Space
    {
        $other = User::factory()->create();
        Space::factory()->for($other)->create(['slug' => $attributes['slug']]);

        return parent::execute($space, $attributes);
    }
}

beforeEach(function () {
    Plan::factory()->free()->create();

    $this->owner = User::factory()->create();
});

it('derives a slug from the title', function () {
    $this->actingAs($this->owner)->post(route('spaces.store'), ['title' => 'Acme Testimonials']);

    expect(Space::query()->firstOrFail()->slug)->toBe('acme-testimonials');
});

it('normalises the derived slug', function () {
    $this->actingAs($this->owner)->post(route('spaces.store'), [
        'title' => '  Acme & Co.! Testimonials  ',
    ]);

    expect(Space::query()->firstOrFail()->slug)->toBe('acme-co-testimonials');
});

it('makes a taken derived slug unique', function () {
    $other = User::factory()->create();
    Space::factory()->for($other)->create(['slug' => 'acme-testimonials']);

    $this->actingAs($this->owner)->post(route('spaces.store'), ['title' => 'Acme Testimonials']);

    expect(Space::query()->where('user_id', $this->owner->getKey())->firstOrFail()->slug)
        ->toBe('acme-testimonials-2');
});

it('keeps a suffixed slug within the stored maximum length', function () {
    $title = str_repeat('long-title-', 12);

    $other = User::factory()->create();
    Space::factory()->for($other)->create(['slug' => SpaceSlug::derive($title)]);

    $this->actingAs($this->owner)->post(route('spaces.store'), ['title' => $title]);

    $slug = Space::query()->where('user_id', $this->owner->getKey())->firstOrFail()->slug;

    expect(strlen($slug))->toBeLessThanOrEqual(120)
        ->and($slug)->not->toBe(SpaceSlug::derive($title));
});

it('rejects a title that derives no slug', function () {
    $response = $this->actingAs($this->owner)->post(route('spaces.store'), ['title' => '!!!']);

    $response->assertSessionHasErrors('title');
    $response->assertRedirect();

    expect(Space::query()->count())->toBe(0);
});

it('accepts a title that derives no slug when a slug is supplied', function () {
    $response = $this->actingAs($this->owner)->post(route('spaces.store'), [
        'title' => '!!!',
        'slug' => 'supplied-address',
    ]);

    $response->assertSessionHasNoErrors();

    expect(Space::query()->firstOrFail()->slug)->toBe('supplied-address');
});

it('rejects a slug with an invalid shape', function () {
    $response = $this->actingAs($this->owner)->post(route('spaces.store'), [
        'title' => 'Acme',
        'slug' => 'Not A Slug',
    ]);

    $response->assertSessionHasErrors('slug');
    $response->assertRedirect();

    expect(Space::query()->count())->toBe(0);
});

it('rejects a slug that is already taken', function () {
    $other = User::factory()->create();
    Space::factory()->for($other)->create(['slug' => 'taken-slug']);

    $response = $this->actingAs($this->owner)->post(route('spaces.store'), [
        'title' => 'Acme',
        'slug' => 'taken-slug',
    ]);

    $response->assertSessionHasErrors('slug');
    $response->assertRedirect();

    expect(Space::query()->where('user_id', $this->owner->getKey())->count())->toBe(0);
});

it('rejects a slug held by another account', function () {
    $other = User::factory()->create();
    $space = Space::factory()->for($other)->create(['slug' => 'their-slug']);

    $response = $this->actingAs($this->owner)->post(route('spaces.store'), [
        'title' => 'Acme',
        'slug' => 'their-slug',
    ]);

    $response->assertSessionHasErrors('slug');

    expect($space->fresh()->slug)->toBe('their-slug');
});

it('does not silently change a supplied duplicate slug', function () {
    $other = User::factory()->create();
    Space::factory()->for($other)->create(['slug' => 'wanted-slug']);

    $response = $this->actingAs($this->owner)->post(route('spaces.store'), [
        'title' => 'Acme',
        'slug' => 'wanted-slug',
    ]);

    $response->assertSessionHasErrors('slug');

    $created = Space::query()->where('user_id', $this->owner->getKey())->first();

    expect($created)->toBeNull()
        ->and(Space::query()->where('slug', 'wanted-slug')->count())->toBe(1);
});

it('reports a slug taken between the check and the write as a slug validation failure', function () {
    // The request validates the slug for uniqueness before the write, but a
    // concurrent creation can take the slug in between. The write then trips
    // the database's unique constraint, which must surface as a field-level
    // validation failure rather than as an unhandled database error.
    app()->instance(CreateSpaceAction::class, new RacingCreateSpaceAction(
        app(SpaceQuotaGuard::class),
        app(InitialisePredefinedFieldsAction::class),
    ));

    $response = $this->actingAs($this->owner)->post(route('spaces.store'), [
        'title' => 'Acme',
        'slug' => 'raced-slug',
    ]);

    $response->assertSessionHasErrors('slug');
    $response->assertRedirect();

    expect(Space::query()->where('user_id', $this->owner->getKey())->count())->toBe(0);
});

it('reports a slug taken between the check and the write as a slug validation failure on edit', function () {
    $space = Space::factory()->for($this->owner)->create(['slug' => 'editable-slug']);

    app()->instance(UpdateSpaceAction::class, new RacingUpdateSpaceAction);

    $response = $this->actingAs($this->owner)->patch(route('spaces.update', $space), [
        'title' => 'Acme',
        'slug' => 'raced-on-edit',
    ]);

    $response->assertSessionHasErrors('slug');
    $response->assertRedirect();

    expect($space->fresh()->slug)->toBe('editable-slug');
});

it('rejects a reserved slug', function () {
    $response = $this->actingAs($this->owner)->post(route('spaces.store'), [
        'title' => 'Acme',
        'slug' => 'dashboard',
    ]);

    $response->assertSessionHasErrors('slug');

    expect(Space::query()->count())->toBe(0);
});

it('rejects a reserved slug in a different case', function () {
    $response = $this->actingAs($this->owner)->post(route('spaces.store'), [
        'title' => 'Acme',
        'slug' => 'Dashboard',
    ]);

    $response->assertSessionHasErrors('slug');

    expect(Space::query()->count())->toBe(0);
});

it('accepts an edit that does not change the slug', function () {
    $space = Space::factory()->for($this->owner)->create(['slug' => 'my-slug']);

    $response = $this->actingAs($this->owner)->patch(route('spaces.update', $space), [
        'title' => 'Renamed',
        'slug' => 'my-slug',
    ]);

    $response->assertSessionHasNoErrors();

    expect($space->fresh()->slug)->toBe('my-slug')
        ->and($space->fresh()->title)->toBe('Renamed');
});

it('rejects a slug longer than the stored maximum length', function () {
    $response = $this->actingAs($this->owner)->post(route('spaces.store'), [
        'title' => 'Acme',
        'slug' => str_repeat('a', 121),
    ]);

    $response->assertSessionHasErrors('slug');

    expect(Space::query()->count())->toBe(0);
});

it('derives a slug of only lowercase letters, digits and single hyphens', function () {
    $this->actingAs($this->owner)->post(route('spaces.store'), [
        'title' => 'Hello   World — 2026!',
    ]);

    expect(Space::query()->firstOrFail()->slug)->toBe('hello-world-2026');
});

it('releases the slug of a deleted space so it can be used again', function () {
    $other = User::factory()->create();
    $space = Space::factory()->for($other)->create(['slug' => 'recycled-slug']);

    $space->delete();

    $this->actingAs($this->owner)->post(route('spaces.store'), [
        'title' => 'Acme',
        'slug' => 'recycled-slug',
    ]);

    expect(Space::query()->where('user_id', $this->owner->getKey())->count())->toBe(1)
        ->and($space->fresh()->deleted_slug)->toBe('recycled-slug');
});
