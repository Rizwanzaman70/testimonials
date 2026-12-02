<?php

use App\Models\Space;
use App\Models\SpaceField;
use App\Models\Testimonial;
use App\Models\TestimonialValue;
use App\Models\User;

it('preserves the original email representation', function () {
    $testimonial = Testimonial::factory()->create(['email' => 'Respondent@Example.COM']);

    expect($testimonial->fresh()->email)->toBe('Respondent@Example.COM');
});

it('derives the normalised email form', function () {
    $testimonial = Testimonial::factory()->create(['email' => '  Respondent@Example.COM  ']);

    expect($testimonial->fresh()->email_normalized)->toBe('respondent@example.com');
});

it('recomputes the normalised form when the owner corrects the address', function () {
    $testimonial = Testimonial::factory()->create(['email' => 'old@example.com']);

    $testimonial->update(['email' => 'Corrected@Example.com']);

    expect($testimonial->fresh()->email)->toBe('Corrected@Example.com')
        ->and($testimonial->fresh()->email_normalized)->toBe('corrected@example.com');
});

it('does not strip plus addressing or provider specific dots', function () {
    $plus = Testimonial::factory()->create(['email' => 'foo.bar+baz@example.com']);

    expect($plus->fresh()->email_normalized)->toBe('foo.bar+baz@example.com')
        ->and($plus->fresh()->email_normalized)->not->toBe('foobar@example.com');
});

it('rejects an attempt to change the consent timestamp', function () {
    $testimonial = Testimonial::factory()->consented()->create();

    $original = $testimonial->fresh()->consented_at;

    $testimonial->update(['consented_at' => now()->subYear()]);

    expect($testimonial->fresh()->consented_at->timestamp)->toBe($original->timestamp);
});

it('rejects an attempt to change the disclosure version', function () {
    $testimonial = Testimonial::factory()->consented()->create();

    $testimonial->update(['consent_text_version' => '1999-01']);

    expect($testimonial->fresh()->consent_text_version)
        ->toBe(config('testimonials.disclosure.current_version'));
});

it('rejects an attempt to change the withdrawal timestamp', function () {
    $testimonial = Testimonial::factory()->consented()->create();

    $testimonial->update(['consent_withdrawn_at' => now()]);

    expect($testimonial->fresh()->consent_withdrawn_at)->toBeNull();
});

it('rejects an attempt to change the parent space reference', function () {
    $testimonial = Testimonial::factory()->create();
    $otherSpace = Space::factory()->create();

    $testimonial->update(['space_id' => $otherSpace->id]);

    expect($testimonial->fresh()->space_id)->not->toBe($otherSpace->id);
});

it('rejects an attempt to change the creation timestamp', function () {
    $testimonial = Testimonial::factory()->create();

    $original = $testimonial->fresh()->created_at;

    $testimonial->update(['created_at' => now()->subYear()]);

    expect($testimonial->fresh()->created_at->timestamp)->toBe($original->timestamp);
});

it('ignores consent evidence and the creation timestamp in mass assignment', function () {
    $testimonial = Testimonial::factory()->create();

    $originalCreatedAt = $testimonial->fresh()->created_at;

    $testimonial->update([
        'consented_at' => now(),
        'consent_text_version' => '1999-01',
        'consent_withdrawn_at' => now(),
        'created_at' => now()->subYear(),
        'space_id' => Space::factory()->create()->id,
    ]);

    $fresh = $testimonial->fresh();

    expect($fresh->consented_at)->toBeNull()
        ->and($fresh->consent_text_version)->toBeNull()
        ->and($fresh->consent_withdrawn_at)->toBeNull()
        ->and($fresh->created_at->timestamp)->toBe($originalCreatedAt->timestamp);
});

it('lets an authorised withdrawal operation set the withdrawal timestamp', function () {
    $testimonial = Testimonial::factory()->consented()->create();

    $grantedAt = $testimonial->fresh()->consented_at;

    $testimonial->withdrawConsent();

    $fresh = $testimonial->fresh();

    expect($fresh->consent_withdrawn_at)->not->toBeNull()
        ->and($fresh->consented_at->timestamp)->toBe($grantedAt->timestamp);
});

it('updates the updated timestamp on an edit and leaves the creation timestamp unchanged', function () {
    $testimonial = Testimonial::factory()->create();

    $createdAt = $testimonial->fresh()->created_at;

    $testimonial->update(['text' => 'A revised testimonial.']);

    $fresh = $testimonial->fresh();

    expect($fresh->text)->toBe('A revised testimonial.')
        ->and($fresh->created_at->timestamp)->toBe($createdAt->timestamp)
        ->and($fresh->updated_at->greaterThanOrEqualTo($createdAt))->toBeTrue();
});

it('permits two testimonials to share an email address', function () {
    Testimonial::factory()->create(['email' => 'shared@example.com']);
    $second = Testimonial::factory()->create(['email' => 'shared@example.com']);

    expect($second->fresh()->email)->toBe('shared@example.com')
        ->and(Testimonial::query()->where('email', 'shared@example.com')->count())->toBe(2);
});

it('excludes a deleted testimonial from the owner space count', function () {
    $space = Space::factory()->create();

    Testimonial::factory()->for($space)->create();
    $deleted = Testimonial::factory()->for($space)->create();
    $deleted->delete();

    expect($space->testimonials()->count())->toBe(1);
});

it('keeps a deleted testimonial answers stored', function () {
    $testimonial = Testimonial::factory()->create();
    $field = SpaceField::factory()->for($testimonial->space)->create();

    TestimonialValue::factory()->create([
        'testimonial_id' => $testimonial->id,
        'space_field_id' => $field->id,
    ]);

    $testimonial->delete();

    expect(TestimonialValue::query()->count())->toBe(1)
        ->and(Testimonial::query()->whereKey($testimonial->id)->first())->toBeNull()
        ->and(Testimonial::query()->withTrashed()->whereKey($testimonial->id)->first())->not->toBeNull();
});

it('starts a new testimonial uncurated', function () {
    $testimonial = Testimonial::factory()->create();

    expect($testimonial->is_favourite)->toBeFalse()
        ->and($testimonial->is_wall_of_love)->toBeFalse()
        ->and($testimonial->is_hidden)->toBeFalse()
        ->and($testimonial->consented_at)->toBeNull();
});

it('resolves the owning account through the space', function () {
    $user = User::factory()->create();
    $space = Space::factory()->for($user)->create();
    $testimonial = Testimonial::factory()->for($space)->create();

    expect($testimonial->space->user->is($user))->toBeTrue();
});
