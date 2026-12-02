<?php

use App\Models\Embed;
use App\Models\Space;
use App\Models\SpaceField;
use App\Models\Testimonial;
use App\Models\TestimonialValue;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Historical answer protection
|--------------------------------------------------------------------------
|
| An answered field carries the respondent's historical answers, so the
| database must refuse to remove it. The composite foreign key from
| `testimonial_values` to `space_fields` is therefore RESTRICT.
|
*/

it('refuses to permanently delete a field that has been answered', function () {
    $space = Space::factory()->create();
    $field = SpaceField::factory()->for($space)->create();
    $testimonial = Testimonial::factory()->for($space)->create();

    TestimonialValue::factory()->create([
        'testimonial_id' => $testimonial->id,
        'space_field_id' => $field->id,
    ]);

    expect(fn () => DB::table('space_fields')->where('id', $field->id)->delete())
        ->toThrow(QueryException::class)
        ->and(SpaceField::query()->whereKey($field->id)->exists())->toBeTrue()
        ->and(TestimonialValue::query()->count())->toBe(1);
});

it('preserves the answers of a retired field', function () {
    $space = Space::factory()->create();
    $field = SpaceField::factory()->for($space)->create();
    $testimonial = Testimonial::factory()->for($space)->create();

    TestimonialValue::factory()->create([
        'testimonial_id' => $testimonial->id,
        'space_field_id' => $field->id,
    ]);

    $field->update(['lifecycle' => 'retired']);

    expect(TestimonialValue::query()->count())->toBe(1)
        ->and($field->fresh()->lifecycle->value)->toBe('retired');
});

it('removes the answers of a permanently deleted testimonial', function () {
    $space = Space::factory()->create();
    $field = SpaceField::factory()->for($space)->create();
    $testimonial = Testimonial::factory()->for($space)->create();

    TestimonialValue::factory()->create([
        'testimonial_id' => $testimonial->id,
        'space_field_id' => $field->id,
    ]);

    DB::table('testimonials')->where('id', $testimonial->id)->delete();

    expect(TestimonialValue::query()->count())->toBe(0);
});

it('removes a field that has never been answered', function () {
    $space = Space::factory()->create();
    $field = SpaceField::factory()->for($space)->create();

    DB::table('space_fields')->where('id', $field->id)->delete();

    expect(SpaceField::query()->count())->toBe(0);
});

it('removes the visibility preferences of a permanently deleted field', function () {
    $space = Space::factory()->create();
    $field = SpaceField::factory()->for($space)->create();
    $embed = Embed::factory()->for($space)->create();

    DB::table('embed_field_visibility')->insert([
        'embed_id' => $embed->id,
        'space_field_id' => $field->id,
        'space_id' => $space->id,
        'visible' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('space_fields')->where('id', $field->id)->delete();

    expect(DB::table('embed_field_visibility')->count())->toBe(0);
});

/*
|--------------------------------------------------------------------------
| Rating range
|--------------------------------------------------------------------------
|
| The rating is a score on a five-point scale, enforced by a database CHECK
| constraint rather than by application validation alone.
|
*/

it('accepts a null rating', function () {
    $testimonial = Testimonial::factory()->create(['rating' => null]);

    expect($testimonial->fresh()->rating)->toBeNull();
});

it('accepts the lowest rating in the range', function () {
    $testimonial = Testimonial::factory()->create(['rating' => 1]);

    expect($testimonial->fresh()->rating)->toBe(1);
});

it('accepts the highest rating in the range', function () {
    $testimonial = Testimonial::factory()->create(['rating' => 5]);

    expect($testimonial->fresh()->rating)->toBe(5);
});

it('rejects a rating below the range', function () {
    expect(fn () => DB::table('testimonials')->insert([
        'space_id' => Space::factory()->create()->id,
        'name' => 'Respondent',
        'email' => 'respondent@example.com',
        'email_normalized' => 'respondent@example.com',
        'text' => 'A testimonial.',
        'rating' => 0,
        'is_favourite' => false,
        'is_wall_of_love' => false,
        'is_hidden' => false,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

it('rejects a rating above the range', function () {
    expect(fn () => DB::table('testimonials')->insert([
        'space_id' => Space::factory()->create()->id,
        'name' => 'Respondent',
        'email' => 'respondent@example.com',
        'email_normalized' => 'respondent@example.com',
        'text' => 'A testimonial.',
        'rating' => 6,
        'is_favourite' => false,
        'is_wall_of_love' => false,
        'is_hidden' => false,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

it('rejects a rating far above the range', function () {
    expect(fn () => DB::table('testimonials')->insert([
        'space_id' => Space::factory()->create()->id,
        'name' => 'Respondent',
        'email' => 'respondent@example.com',
        'email_normalized' => 'respondent@example.com',
        'text' => 'A testimonial.',
        'rating' => 200,
        'is_favourite' => false,
        'is_wall_of_love' => false,
        'is_hidden' => false,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

it('rejects an out of range rating written through the model', function () {
    $testimonial = Testimonial::factory()->create();

    expect(fn () => $testimonial->update(['rating' => 0]))
        ->toThrow(QueryException::class)
        ->and($testimonial->fresh()->rating)->toBeNull();
});

/*
|--------------------------------------------------------------------------
| Embed item limit
|--------------------------------------------------------------------------
|
| The number of testimonials an embed renders at most, bounded by the
| database.
|
*/

it('defaults an embed item limit to twelve', function () {
    $embed = Embed::factory()->create();

    expect($embed->fresh()->item_limit)->toBe(12)
        ->and($embed->fresh()->item_limit)->toBe(config('testimonials.embeds.item_limit.default'));
});

it('accepts the lowest permitted embed item limit', function () {
    $embed = Embed::factory()->create(['item_limit' => 1]);

    expect($embed->fresh()->item_limit)->toBe(1);
});

it('accepts the highest permitted embed item limit', function () {
    $embed = Embed::factory()->create(['item_limit' => 50]);

    expect($embed->fresh()->item_limit)->toBe(50);
});

it('rejects an embed item limit below the minimum', function () {
    expect(fn () => Embed::factory()->create(['item_limit' => 0]))
        ->toThrow(QueryException::class);
});

it('rejects an embed item limit above the maximum', function () {
    expect(fn () => Embed::factory()->create(['item_limit' => 51]))
        ->toThrow(QueryException::class);
});

it('declares the rating and item limit checks in the schema', function () {
    $constraints = collect(DB::select(
        'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS '
        .'WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_TYPE = \'CHECK\''
    ))->pluck('CONSTRAINT_NAME');

    expect($constraints->all())->toContain(
        'testimonials_rating_range_check',
        'embeds_item_limit_range_check',
    );
});
