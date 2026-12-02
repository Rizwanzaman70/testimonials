<?php

use App\Models\Space;
use App\Models\SpaceField;
use App\Models\Testimonial;
use App\Models\TestimonialValue;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('derives the space reference from the trusted parent testimonial', function () {
    $space = Space::factory()->create();
    $testimonial = Testimonial::factory()->for($space)->create();
    $field = SpaceField::factory()->for($space)->create();

    $value = TestimonialValue::factory()->create([
        'testimonial_id' => $testimonial->id,
        'space_field_id' => $field->id,
    ]);

    expect($value->space_id)->toBe($space->id);
});

it('ignores a client supplied space reference', function () {
    $space = Space::factory()->create();
    $otherSpace = Space::factory()->create();
    $testimonial = Testimonial::factory()->for($space)->create();
    $field = SpaceField::factory()->for($space)->create();

    $value = TestimonialValue::factory()->create([
        'testimonial_id' => $testimonial->id,
        'space_field_id' => $field->id,
        'space_id' => $otherSpace->id,
    ]);

    expect($value->space_id)->toBe($space->id);
});

it('rejects an answer whose field belongs to another space', function () {
    $space = Space::factory()->create();
    $otherSpace = Space::factory()->create();

    $testimonial = Testimonial::factory()->for($space)->create();
    $otherField = SpaceField::factory()->for($otherSpace)->create();

    expect(fn () => DB::table('testimonial_values')->insert([
        'testimonial_id' => $testimonial->id,
        'space_field_id' => $otherField->id,
        'space_id' => $space->id,
        'value' => 'Cross-space answer',
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

it('rejects an answer whose testimonial belongs to another space', function () {
    $space = Space::factory()->create();
    $otherSpace = Space::factory()->create();

    $otherTestimonial = Testimonial::factory()->for($otherSpace)->create();
    $field = SpaceField::factory()->for($space)->create();

    expect(fn () => DB::table('testimonial_values')->insert([
        'testimonial_id' => $otherTestimonial->id,
        'space_field_id' => $field->id,
        'space_id' => $space->id,
        'value' => 'Cross-space answer',
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

it('rejects an answer whose space reference disagrees with its testimonial', function () {
    $space = Space::factory()->create();
    $otherSpace = Space::factory()->create();

    $testimonial = Testimonial::factory()->for($space)->create();
    $field = SpaceField::factory()->for($space)->create();

    expect(fn () => DB::table('testimonial_values')->insert([
        'testimonial_id' => $testimonial->id,
        'space_field_id' => $field->id,
        'space_id' => $otherSpace->id,
        'value' => 'Disagreeing answer',
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

it('rejects an answer whose space reference disagrees with its field', function () {
    $space = Space::factory()->create();
    $otherSpace = Space::factory()->create();

    $testimonial = Testimonial::factory()->for($space)->create();
    $field = SpaceField::factory()->for($space)->create();

    expect(fn () => DB::table('testimonial_values')->insert([
        'testimonial_id' => $testimonial->id,
        'space_field_id' => $field->id,
        'space_id' => $otherSpace->id,
        'value' => 'Disagreeing answer',
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

it('rejects a duplicate answer for the same testimonial and field', function () {
    $space = Space::factory()->create();
    $testimonial = Testimonial::factory()->for($space)->create();
    $field = SpaceField::factory()->for($space)->create();

    TestimonialValue::factory()->create([
        'testimonial_id' => $testimonial->id,
        'space_field_id' => $field->id,
    ]);

    expect(fn () => TestimonialValue::factory()->create([
        'testimonial_id' => $testimonial->id,
        'space_field_id' => $field->id,
    ]))->toThrow(QueryException::class);
});

it('accepts a null value', function () {
    $space = Space::factory()->create();
    $testimonial = Testimonial::factory()->for($space)->create();
    $field = SpaceField::factory()->for($space)->create();

    $value = TestimonialValue::factory()->empty()->create([
        'testimonial_id' => $testimonial->id,
        'space_field_id' => $field->id,
    ]);

    expect($value->fresh()->value)->toBeNull();
});

it('resolves the testimonial and the field of an answer', function () {
    $space = Space::factory()->create();
    $testimonial = Testimonial::factory()->for($space)->create();
    $field = SpaceField::factory()->for($space)->create();

    $value = TestimonialValue::factory()->create([
        'testimonial_id' => $testimonial->id,
        'space_field_id' => $field->id,
    ]);

    expect($value->testimonial->is($testimonial))->toBeTrue()
        ->and($value->spaceField->is($field))->toBeTrue();
});
