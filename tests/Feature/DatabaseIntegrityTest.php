<?php

use App\Models\Embed;
use App\Models\EmbedFieldVisibility;
use App\Models\Space;
use App\Models\SpaceField;
use App\Models\Testimonial;
use App\Models\TestimonialValue;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('runs the suite against the dedicated disposable MySQL test database', function () {
    $connection = DB::connection();

    expect(config('database.default'))->toBe('mysql_testing')
        ->and($connection->getDriverName())->toBe('mysql')
        ->and($connection->getDatabaseName())->toBe('testimonials_test')
        ->and($connection->getDatabaseName())->not->toBe(config('database.connections.mysql.database'))
        ->and($connection->getDatabaseName())->not->toBe('Testimonials');
});

it('has applied all eleven migrations of this change', function () {
    $applied = collect(DB::table('migrations')->pluck('migration'))
        ->filter(fn (string $migration) => str_starts_with($migration, '2026_12_02_093'));

    expect($applied)->toHaveCount(11);
});

it('creates the composite unique index on every parent of a cross-space constrained table', function () {
    foreach (['testimonials', 'space_fields', 'embeds'] as $table) {
        $indexes = collect(Schema::getIndexes($table))
            ->filter(fn (array $index) => $index['columns'] === ['id', 'space_id']);

        expect($indexes)->not->toBeEmpty();
    }
});

it('binds a testimonial value to both of its parents by their space reference', function () {
    $foreignKeys = collect(Schema::getForeignKeys('testimonial_values'))
        ->filter(fn (array $key) => in_array('space_id', $key['columns'], true))
        ->map(fn (array $key) => implode(',', $key['columns']).' -> '.$key['foreign_table']);

    expect($foreignKeys->values()->all())->toContain(
        'testimonial_id,space_id -> testimonials',
        'space_field_id,space_id -> space_fields',
    );
});

it('binds an embed field visibility row to both of its parents by their space reference', function () {
    $foreignKeys = collect(Schema::getForeignKeys('embed_field_visibility'))
        ->filter(fn (array $key) => in_array('space_id', $key['columns'], true))
        ->map(fn (array $key) => implode(',', $key['columns']).' -> '.$key['foreign_table']);

    expect($foreignKeys->values()->all())->toContain(
        'embed_id,space_id -> embeds',
        'space_field_id,space_id -> space_fields',
    );
});

it('rejects a cross-space answer through the database constraint alone', function () {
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
    ]))->toThrow(QueryException::class)
        ->and(TestimonialValue::query()->count())->toBe(0);
});

it('rejects a cross-space embed visibility row through the database constraint alone', function () {
    $space = Space::factory()->create();
    $otherSpace = Space::factory()->create();

    $embed = Embed::factory()->for($space)->create();
    $otherField = SpaceField::factory()->for($otherSpace)->create();

    expect(fn () => DB::table('embed_field_visibility')->insert([
        'embed_id' => $embed->id,
        'space_field_id' => $otherField->id,
        'space_id' => $space->id,
        'visible' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class)
        ->and(EmbedFieldVisibility::query()->count())->toBe(0);
});

it('refuses to remove a space while its testimonials remain', function () {
    $space = Space::factory()->create();
    Testimonial::factory()->for($space)->create();

    expect(fn () => DB::table('spaces')->where('id', $space->id)->delete())
        ->toThrow(QueryException::class)
        ->and(Space::query()->withTrashed()->whereKey($space->id)->exists())->toBeTrue();
});

it('removes a space dependents when the space is permanently removed', function () {
    $space = Space::factory()->create();
    $field = SpaceField::factory()->for($space)->create();
    $embed = Embed::factory()->for($space)->create();
    EmbedFieldVisibility::factory()->create([
        'embed_id' => $embed->id,
        'space_field_id' => $field->id,
    ]);

    DB::table('spaces')->where('id', $space->id)->delete();

    expect(SpaceField::query()->count())->toBe(0)
        ->and(Embed::query()->count())->toBe(0)
        ->and(EmbedFieldVisibility::query()->count())->toBe(0);
});
