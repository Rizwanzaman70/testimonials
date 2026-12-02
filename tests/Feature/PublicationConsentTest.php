<?php

use App\Models\Space;
use App\Models\Testimonial;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Publication consent protection
|--------------------------------------------------------------------------
|
| The write-time guard stops an ordinary application operation from newly
| selecting a testimonial for the Wall of Love unless consent was granted
| and has not been withdrawn.
|
| The read-time scope is independently protective: even if inconsistent data
| is written straight to the database, the public query still excludes it.
|
*/

it('refuses to newly select a testimonial without consent', function () {
    $testimonial = Testimonial::factory()->create();

    expect($testimonial->canBePublished())->toBeFalse();

    $testimonial->update(['is_wall_of_love' => true]);

    expect($testimonial->fresh()->is_wall_of_love)->toBeFalse();
});

it('refuses to newly select a testimonial whose consent was withdrawn', function () {
    $testimonial = Testimonial::factory()->withdrawn()->create();

    $testimonial->update(['is_wall_of_love' => true]);

    expect($testimonial->fresh()->is_wall_of_love)->toBeFalse();
});

it('selects a consented testimonial for the wall of love', function () {
    $testimonial = Testimonial::factory()->consented()->create();

    $testimonial->update(['is_wall_of_love' => true]);

    expect($testimonial->fresh()->is_wall_of_love)->toBeTrue();
});

it('allows a consent withdrawal on a published testimonial', function () {
    $testimonial = Testimonial::factory()->published()->create();

    $testimonial->withdrawConsent();

    expect($testimonial->fresh()->consent_withdrawn_at)->not->toBeNull()
        ->and($testimonial->fresh()->is_wall_of_love)->toBeTrue();
});

it('allows a published testimonial to be hidden', function () {
    $testimonial = Testimonial::factory()->published()->create();

    $testimonial->update(['is_hidden' => true]);

    expect($testimonial->fresh()->is_hidden)->toBeTrue();
});

it('allows a published testimonial to be deselected from the wall of love', function () {
    $testimonial = Testimonial::factory()->published()->create();

    $testimonial->update(['is_wall_of_love' => false]);

    expect($testimonial->fresh()->is_wall_of_love)->toBeFalse();
});

it('allows a published testimonial to be deleted', function () {
    $testimonial = Testimonial::factory()->published()->create();

    $testimonial->delete();

    expect($testimonial->fresh()->trashed())->toBeTrue();
});

it('keeps the selection of a testimonial that was published before its consent was withdrawn', function () {
    $testimonial = Testimonial::factory()->published()->create();

    $testimonial->withdrawConsent();

    expect($testimonial->fresh()->is_wall_of_love)->toBeTrue()
        ->and(Testimonial::query()->publiclyVisible()->count())->toBe(0);
});

it('excludes a testimonial that was written to the database without consent', function () {
    $space = Space::factory()->create();

    DB::table('testimonials')->insert([
        'space_id' => $space->id,
        'name' => 'Respondent',
        'email' => 'respondent@example.com',
        'email_normalized' => 'respondent@example.com',
        'text' => 'A testimonial.',
        'rating' => null,
        'consented_at' => null,
        'consent_text_version' => null,
        'consent_withdrawn_at' => null,
        'is_favourite' => false,
        'is_wall_of_love' => true,
        'is_hidden' => false,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(Testimonial::query()->publiclyVisible()->count())->toBe(0);
});

it('excludes a testimonial that was written to the database with a withdrawn consent', function () {
    $space = Space::factory()->create();

    DB::table('testimonials')->insert([
        'space_id' => $space->id,
        'name' => 'Respondent',
        'email' => 'respondent@example.com',
        'email_normalized' => 'respondent@example.com',
        'text' => 'A testimonial.',
        'rating' => null,
        'consented_at' => now(),
        'consent_text_version' => '2026-11',
        'consent_withdrawn_at' => now(),
        'is_favourite' => false,
        'is_wall_of_love' => true,
        'is_hidden' => false,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(Testimonial::query()->publiclyVisible()->count())->toBe(0);
});

it('excludes a testimonial that was written to the database as hidden', function () {
    $space = Space::factory()->create();

    DB::table('testimonials')->insert([
        'space_id' => $space->id,
        'name' => 'Respondent',
        'email' => 'respondent@example.com',
        'email_normalized' => 'respondent@example.com',
        'text' => 'A testimonial.',
        'rating' => null,
        'consented_at' => now(),
        'consent_text_version' => '2026-11',
        'consent_withdrawn_at' => null,
        'is_favourite' => false,
        'is_wall_of_love' => true,
        'is_hidden' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(Testimonial::query()->publiclyVisible()->count())->toBe(0);
});

it('includes a testimonial that was written to the database with a valid consent', function () {
    $space = Space::factory()->create();

    DB::table('testimonials')->insert([
        'space_id' => $space->id,
        'name' => 'Respondent',
        'email' => 'respondent@example.com',
        'email_normalized' => 'respondent@example.com',
        'text' => 'A testimonial.',
        'rating' => null,
        'consented_at' => now(),
        'consent_text_version' => '2026-11',
        'consent_withdrawn_at' => null,
        'is_favourite' => false,
        'is_wall_of_love' => true,
        'is_hidden' => false,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(Testimonial::query()->publiclyVisible()->count())->toBe(1);
});
