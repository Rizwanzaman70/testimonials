<?php

use App\Enums\FieldMode;
use App\Enums\SpaceStatus;
use App\Models\Embed;
use App\Models\EmbedFieldVisibility;
use App\Models\Plan;
use App\Models\PlanStripePrice;
use App\Models\Space;
use App\Models\SpaceField;
use App\Models\Testimonial;
use App\Models\TestimonialValue;
use App\Models\WebhookEvent;

it('produces a valid persisted model from every factory', function () {
    expect(Plan::factory()->create())->toBeInstanceOf(Plan::class)
        ->and(PlanStripePrice::factory()->create())->toBeInstanceOf(PlanStripePrice::class)
        ->and(Space::factory()->create())->toBeInstanceOf(Space::class)
        ->and(SpaceField::factory()->create())->toBeInstanceOf(SpaceField::class)
        ->and(Testimonial::factory()->create())->toBeInstanceOf(Testimonial::class)
        ->and(TestimonialValue::factory()->create())->toBeInstanceOf(TestimonialValue::class)
        ->and(Embed::factory()->create())->toBeInstanceOf(Embed::class)
        ->and(EmbedFieldVisibility::factory()->create())->toBeInstanceOf(EmbedFieldVisibility::class)
        ->and(WebhookEvent::factory()->create())->toBeInstanceOf(WebhookEvent::class);
});

it('produces a space in the soft deleted state with a released slug', function () {
    $space = Space::factory()->softDeleted()->create(['slug' => 'acme']);

    $fresh = $space->fresh();

    expect($fresh->trashed())->toBeTrue()
        ->and($fresh->deleted_at)->not->toBeNull()
        ->and($fresh->slug)->toBeNull()
        ->and($fresh->deleted_slug)->toBe('acme')
        ->and(Space::query()->count())->toBe(0)
        ->and(Space::query()->withTrashed()->count())->toBe(1);
});

it('produces a space in the archived state', function () {
    $space = Space::factory()->archived()->create();

    expect($space->status)->toBe(SpaceStatus::Archived)
        ->and($space->trashed())->toBeFalse();
});

it('produces a testimonial in the consented state', function () {
    $testimonial = Testimonial::factory()->consented()->create();

    expect($testimonial->consented_at)->not->toBeNull()
        ->and($testimonial->consent_text_version)
        ->toBe(config('testimonials.disclosure.current_version'))
        ->and($testimonial->consent_withdrawn_at)->toBeNull();
});

it('produces a testimonial in the withdrawn state', function () {
    $testimonial = Testimonial::factory()->withdrawn()->create();

    expect($testimonial->consented_at)->not->toBeNull()
        ->and($testimonial->consent_withdrawn_at)->not->toBeNull();
});

it('produces a testimonial in the hidden state', function () {
    $testimonial = Testimonial::factory()->hidden()->create();

    expect($testimonial->is_hidden)->toBeTrue();
});

it('produces a testimonial in the wall of love state', function () {
    // The Wall of Love selection alone is not enough to publish a
    // testimonial: the publication guard requires consent as well. The
    // `published()` state combines both.
    $testimonial = Testimonial::factory()->consented()->wallOfLove()->create();

    expect($testimonial->is_wall_of_love)->toBeTrue();
});

it('produces a testimonial in the published state', function () {
    $testimonial = Testimonial::factory()->published()->create();

    expect($testimonial->is_wall_of_love)->toBeTrue()
        ->and($testimonial->consented_at)->not->toBeNull()
        ->and($testimonial->consent_withdrawn_at)->toBeNull()
        ->and($testimonial->is_hidden)->toBeFalse();
});

it('produces a testimonial in the soft deleted state', function () {
    $testimonial = Testimonial::factory()->softDeleted()->create();

    $fresh = $testimonial->fresh();

    expect($fresh->trashed())->toBeTrue()
        ->and($fresh->deleted_at)->not->toBeNull()
        ->and(Testimonial::query()->count())->toBe(0)
        ->and(Testimonial::query()->withTrashed()->count())->toBe(1);
});

it('produces a space with exactly the six predefined fields in their documented modes', function () {
    $space = Space::factory()->withPredefinedFields()->create();

    $fields = $space->spaceFields()->orderBy('display_order')->get();

    expect($fields)->toHaveCount(6)
        ->and($fields->pluck('field_key')->all())->toBe([
            'company',
            'avatar',
            'website',
            'linkedin',
            'twitter',
            'other_social',
        ])
        ->and($fields->every(fn (SpaceField $field) => $field->mode === FieldMode::Off))->toBeTrue()
        ->and($fields->every(fn (SpaceField $field) => $field->is_predefined))->toBeTrue()
        ->and($fields->every(fn (SpaceField $field) => $field->is_public_displayable))->toBeTrue()
        ->and($fields->pluck('display_order')->all())->toBe([0, 1, 2, 3, 4, 5]);
});
