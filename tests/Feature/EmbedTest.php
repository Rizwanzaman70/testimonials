<?php

use App\Enums\EmbedLayout;
use App\Enums\EmbedThemeMode;
use App\Models\Embed;
use App\Models\EmbedFieldVisibility;
use App\Models\Space;
use App\Models\SpaceField;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('gives a created embed a unique twenty six character public identifier', function () {
    $embed = Embed::factory()->create();

    expect($embed->public_id)->toHaveLength(26);

    $other = Embed::factory()->create();

    expect($other->public_id)->not->toBe($embed->public_id);
});

it('rejects a duplicate embed public identifier', function () {
    $embed = Embed::factory()->create();

    // A supplied identifier is discarded and a fresh one generated, so the
    // collision never reaches the database. The unique index remains the
    // backstop for a raw write that bypasses the model.
    $second = Embed::factory()->create(['public_id' => $embed->public_id]);

    expect($second->public_id)->not->toBe($embed->public_id)
        ->and(Embed::where('public_id', $embed->public_id)->count())->toBe(1);
});

it('refuses a duplicate embed public identifier written directly to the database', function () {
    $embed = Embed::factory()->create();

    expect(fn () => DB::table('embeds')->insert([
        'space_id' => $embed->space_id,
        'public_id' => $embed->public_id,
        'name' => 'Duplicate',
        'layout' => 'masonry',
        'theme_mode' => 'light',
        'background_color' => '#ffffff',
        'animation_enabled' => false,
        'spacing_preset' => 'comfortable',
        'card_style' => 'elevated',
        'item_limit' => 12,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

it('stores an embed against its space with its configuration', function () {
    $space = Space::factory()->create();

    $embed = Embed::factory()->for($space)->create([
        'name' => 'Homepage widget',
        'layout' => EmbedLayout::Carousel,
        'theme_mode' => EmbedThemeMode::Dark,
        'background_color' => '#101010',
        'animation_enabled' => true,
        'spacing_preset' => 'compact',
        'card_style' => 'flat',
        'display_options' => ['show_rating' => true],
    ]);

    $fresh = $embed->fresh();

    expect($fresh->space_id)->toBe($space->id)
        ->and($fresh->name)->toBe('Homepage widget')
        ->and($fresh->layout)->toBe(EmbedLayout::Carousel)
        ->and($fresh->theme_mode)->toBe(EmbedThemeMode::Dark)
        ->and($fresh->background_color)->toBe('#101010')
        ->and($fresh->animation_enabled)->toBeTrue()
        ->and($fresh->spacing_preset)->toBe('compact')
        ->and($fresh->card_style)->toBe('flat')
        ->and($fresh->display_options)->toBe(['show_rating' => true]);
});

it('permits multiple embeds against the same space', function () {
    $space = Space::factory()->create();

    Embed::factory()->for($space)->create();
    Embed::factory()->for($space)->create();

    expect($space->embeds()->count())->toBe(2);
});

it('defaults a created embed to not visible for any field', function () {
    $space = Space::factory()->create();
    $embed = Embed::factory()->for($space)->create();
    $field = SpaceField::factory()->for($space)->create();

    expect($embed->embedFieldVisibility()->count())->toBe(0)
        ->and(EmbedFieldVisibility::query()->where('embed_id', $embed->id)->count())->toBe(0)
        ->and($field->id)->not->toBeNull();
});

it('defaults a created visibility row to not visible', function () {
    $space = Space::factory()->create();
    $embed = Embed::factory()->for($space)->create();
    $field = SpaceField::factory()->for($space)->create();

    $visibility = EmbedFieldVisibility::factory()->create([
        'embed_id' => $embed->id,
        'space_field_id' => $field->id,
    ]);

    expect($visibility->visible)->toBeFalse();
});

it('rejects a second visibility row for the same embed and field', function () {
    $space = Space::factory()->create();
    $embed = Embed::factory()->for($space)->create();
    $field = SpaceField::factory()->for($space)->create();

    EmbedFieldVisibility::factory()->create([
        'embed_id' => $embed->id,
        'space_field_id' => $field->id,
    ]);

    expect(fn () => EmbedFieldVisibility::factory()->create([
        'embed_id' => $embed->id,
        'space_field_id' => $field->id,
    ]))->toThrow(QueryException::class);
});

it('derives the visibility space reference from the embed', function () {
    $space = Space::factory()->create();
    $otherSpace = Space::factory()->create();
    $embed = Embed::factory()->for($space)->create();
    $field = SpaceField::factory()->for($space)->create();

    $visibility = EmbedFieldVisibility::factory()->create([
        'embed_id' => $embed->id,
        'space_field_id' => $field->id,
        'space_id' => $otherSpace->id,
    ]);

    expect($visibility->space_id)->toBe($space->id);
});

it('rejects a visibility row whose field belongs to another space', function () {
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
    ]))->toThrow(QueryException::class);
});

it('rejects a visibility row whose embed belongs to another space', function () {
    $space = Space::factory()->create();
    $otherSpace = Space::factory()->create();

    $otherEmbed = Embed::factory()->for($otherSpace)->create();
    $field = SpaceField::factory()->for($space)->create();

    expect(fn () => DB::table('embed_field_visibility')->insert([
        'embed_id' => $otherEmbed->id,
        'space_field_id' => $field->id,
        'space_id' => $space->id,
        'visible' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

it('rejects a visibility row whose space reference disagrees with either parent', function () {
    $space = Space::factory()->create();
    $otherSpace = Space::factory()->create();

    $embed = Embed::factory()->for($space)->create();
    $field = SpaceField::factory()->for($space)->create();

    expect(fn () => DB::table('embed_field_visibility')->insert([
        'embed_id' => $embed->id,
        'space_field_id' => $field->id,
        'space_id' => $otherSpace->id,
        'visible' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

it('removes a visibility row when its embed is removed', function () {
    $space = Space::factory()->create();
    $embed = Embed::factory()->for($space)->create();
    $field = SpaceField::factory()->for($space)->create();

    EmbedFieldVisibility::factory()->create([
        'embed_id' => $embed->id,
        'space_field_id' => $field->id,
    ]);

    $embed->forceDelete();

    expect(EmbedFieldVisibility::query()->where('embed_id', $embed->id)->count())->toBe(0);
});

it('removes an embed when its space is removed', function () {
    $space = Space::factory()->create();
    $embed = Embed::factory()->for($space)->create();

    $space->forceDelete();

    expect(Embed::query()->whereKey($embed->id)->exists())->toBeFalse();
});
