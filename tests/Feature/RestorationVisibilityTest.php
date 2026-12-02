<?php

use App\Models\Space;
use App\Models\Testimonial;

/*
|--------------------------------------------------------------------------
| Restoration and visibility
|--------------------------------------------------------------------------
|
| Laravel's `restore()` clears the `deleted_at` marker and nothing else. It
| does not reset the consent evidence and it does not reset the moderation
| attributes. A restored testimonial therefore becomes publicly visible only
| when all six conditions of the canonical predicate are satisfied again.
|
| The authorised restoration service — with its quota check, its recovery
| deadline check and its eligible-parent check — is deferred to a later
| change. These tests cover the model-level behaviour that the service will
| call, not the service itself.
|
*/

it('removes an eligible testimonial from the public results when it is hidden', function () {
    $testimonial = Testimonial::factory()->published()->create();

    expect(Testimonial::query()->publiclyVisible()->count())->toBe(1);

    $testimonial->update(['is_hidden' => true]);

    expect(Testimonial::query()->publiclyVisible()->count())->toBe(0);
});

it('restores visibility when an otherwise eligible testimonial is unhidden', function () {
    $testimonial = Testimonial::factory()->published()->hidden()->create();

    expect(Testimonial::query()->publiclyVisible()->count())->toBe(0);

    $testimonial->update(['is_hidden' => false]);

    expect(Testimonial::query()->publiclyVisible()->count())->toBe(1);
});

it('removes a testimonial from the public results when it is soft deleted', function () {
    $testimonial = Testimonial::factory()->published()->create();

    $testimonial->delete();

    expect(Testimonial::query()->publiclyVisible()->count())->toBe(0)
        ->and(Testimonial::query()->count())->toBe(0);
});

it('restores visibility when a deleted eligible testimonial is restored', function () {
    $testimonial = Testimonial::factory()->published()->create();

    $testimonial->delete();

    expect(Testimonial::query()->publiclyVisible()->count())->toBe(0);

    $testimonial->restore();

    expect(Testimonial::query()->publiclyVisible()->count())->toBe(1)
        ->and($testimonial->fresh()->deleted_at)->toBeNull();
});

it('does not restore visibility for a restored testimonial without consent', function () {
    $testimonial = Testimonial::factory()->published()->create();

    $testimonial->delete();

    // The consent evidence is cleared while the testimonial is deleted, to
    // model a submission whose consent was never recorded.
    $testimonial->forceFill(['consented_at' => null, 'consent_text_version' => null])->saveQuietly();

    $testimonial->restore();

    expect(Testimonial::query()->publiclyVisible()->count())->toBe(0);
});

it('does not restore visibility for a restored testimonial whose consent was withdrawn', function () {
    $testimonial = Testimonial::factory()->published()->create();

    $testimonial->delete();
    $testimonial->restore();

    $testimonial->withdrawConsent();

    expect(Testimonial::query()->publiclyVisible()->count())->toBe(0);
});

it('does not restore visibility for a restored testimonial that was hidden', function () {
    $testimonial = Testimonial::factory()->published()->create();

    $testimonial->delete();
    $testimonial->restore();

    $testimonial->update(['is_hidden' => true]);

    expect(Testimonial::query()->publiclyVisible()->count())->toBe(0);
});

it('does not restore visibility for a restored testimonial that was never selected', function () {
    $testimonial = Testimonial::factory()->consented()->create();

    $testimonial->delete();
    $testimonial->restore();

    expect(Testimonial::query()->publiclyVisible()->count())->toBe(0);
});

it('prevents public visibility when the parent space is archived', function () {
    $space = Space::factory()->create();
    $testimonial = Testimonial::factory()->for($space)->published()->create();

    expect(Testimonial::query()->publiclyVisible()->count())->toBe(1);

    $space->update(['status' => 'archived']);

    expect(Testimonial::query()->publiclyVisible()->count())->toBe(0);
});

it('prevents public visibility when the parent space is deleted', function () {
    $space = Space::factory()->create();
    $testimonial = Testimonial::factory()->for($space)->published()->create();

    expect(Testimonial::query()->publiclyVisible()->count())->toBe(1);

    $space->delete();

    expect(Testimonial::query()->publiclyVisible()->count())->toBe(0);
});

it('prevents public visibility when the parent space is deleted and the testimonial is restored', function () {
    $space = Space::factory()->create();
    $testimonial = Testimonial::factory()->for($space)->published()->create();

    $space->delete();
    $testimonial->delete();
    $testimonial->restore();

    expect(Testimonial::query()->publiclyVisible()->count())->toBe(0);
});

it('leaves the consent evidence and the moderation state untouched by a restoration', function () {
    $testimonial = Testimonial::factory()->published()->favourite()->create();

    $consentedAt = $testimonial->consented_at;
    $consentVersion = $testimonial->consent_text_version;

    $testimonial->delete();
    $testimonial->restore();

    $fresh = $testimonial->fresh();

    expect($fresh->consented_at->timestamp)->toBe($consentedAt->timestamp)
        ->and($fresh->consent_text_version)->toBe($consentVersion)
        ->and($fresh->is_wall_of_love)->toBeTrue()
        ->and($fresh->is_favourite)->toBeTrue()
        ->and($fresh->is_hidden)->toBeFalse();
});
