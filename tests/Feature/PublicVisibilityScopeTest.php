<?php

use App\Models\Space;
use App\Models\Testimonial;

/**
 * A testimonial that satisfies every condition of the canonical predicate.
 */
function fullyEligibleTestimonial(?Space $space = null): Testimonial
{
    $space ??= Space::factory()->create();

    return Testimonial::factory()
        ->for($space)
        ->consented()
        ->wallOfLove()
        ->create();
}

it('returns a fully eligible testimonial', function () {
    $testimonial = fullyEligibleTestimonial();

    expect(Testimonial::query()->publiclyVisible()->pluck('id')->all())->toBe([$testimonial->id]);
});

it('excludes a testimonial without consent', function () {
    Testimonial::factory()->wallOfLove()->create();

    expect(Testimonial::query()->publiclyVisible()->count())->toBe(0);
});

it('excludes a testimonial whose consent has been withdrawn', function () {
    Testimonial::factory()->withdrawn()->wallOfLove()->create();

    expect(Testimonial::query()->publiclyVisible()->count())->toBe(0);
});

it('excludes a testimonial that is not selected for the wall of love', function () {
    Testimonial::factory()->consented()->create();

    expect(Testimonial::query()->publiclyVisible()->count())->toBe(0);
});

it('excludes a hidden testimonial', function () {
    Testimonial::factory()->consented()->wallOfLove()->hidden()->create();

    expect(Testimonial::query()->publiclyVisible()->count())->toBe(0);
});

it('excludes a deleted testimonial', function () {
    $testimonial = fullyEligibleTestimonial();
    $testimonial->delete();

    expect(Testimonial::query()->publiclyVisible()->count())->toBe(0);
});

it('excludes a testimonial belonging to an archived space', function () {
    $space = Space::factory()->archived()->create();

    fullyEligibleTestimonial($space);

    expect(Testimonial::query()->publiclyVisible()->count())->toBe(0);
});

it('excludes a testimonial belonging to a deleted space', function () {
    $space = Space::factory()->create();

    fullyEligibleTestimonial($space);

    $space->delete();

    expect(Testimonial::query()->publiclyVisible()->count())->toBe(0);
});

it('holds even when trashed rows are explicitly requested', function () {
    $testimonial = fullyEligibleTestimonial();
    $testimonial->delete();

    expect(Testimonial::query()->withTrashed()->publiclyVisible()->count())->toBe(0);
});

it('excludes archived and deleted spaces without any additional space filter', function () {
    fullyEligibleTestimonial(Space::factory()->archived()->create());
    fullyEligibleTestimonial(Space::factory()->archived()->create());

    $deletedSpace = Space::factory()->create();
    fullyEligibleTestimonial($deletedSpace);
    $deletedSpace->delete();

    expect(Testimonial::query()->publiclyVisible()->count())->toBe(0);
});

it('does not broaden visibility for a favourite testimonial', function () {
    Testimonial::factory()->consented()->favourite()->create();

    expect(Testimonial::query()->publiclyVisible()->count())->toBe(0);
});
