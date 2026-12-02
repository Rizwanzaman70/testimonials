<?php

use App\Enums\SpaceStatus;
use App\Models\Embed;
use App\Models\Space;
use App\Models\SpaceField;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('defaults an account timezone to UTC', function () {
    $user = User::factory()->create();

    expect($user->fresh()->timezone)->toBe('UTC');
});

it('persists an explicitly set account timezone', function () {
    $user = User::factory()->create(['timezone' => 'Europe/London']);

    expect($user->fresh()->timezone)->toBe('Europe/London');
});

it('gives a created space a twenty six character public identifier', function () {
    $space = Space::factory()->create();

    expect($space->public_id)->toHaveLength(26);
});

it('gives a created space a unique slug', function () {
    $spaces = Space::factory()->count(3)->create();

    expect($spaces->pluck('slug')->unique())->toHaveCount(3);
});

it('rejects a duplicate slug', function () {
    Space::factory()->create(['slug' => 'acme']);

    expect(fn () => Space::factory()->create(['slug' => 'acme']))
        ->toThrow(QueryException::class);
});

it('rejects a duplicate public identifier', function () {
    $space = Space::factory()->create();

    // A supplied identifier is discarded and a fresh one generated, so the
    // collision never reaches the database. The unique index remains the
    // backstop for a raw write that bypasses the model.
    $second = Space::factory()->create(['public_id' => $space->public_id]);

    expect($second->public_id)->not->toBe($space->public_id)
        ->and(Space::where('public_id', $space->public_id)->count())->toBe(1);
});

it('refuses a duplicate public identifier written directly to the database', function () {
    $space = Space::factory()->create();

    expect(fn () => DB::table('spaces')->insert([
        'user_id' => $space->user_id,
        'title' => 'Duplicate',
        'public_id' => $space->public_id,
        'theme' => 'minimal',
        'rating_enabled' => false,
        'status' => 'active',
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

it('keeps the public identifier unchanged when the slug is edited', function () {
    $space = Space::factory()->create(['slug' => 'acme']);

    $space->update(['slug' => 'acme-corp']);

    expect($space->fresh()->public_id)->toBe($space->public_id)
        ->and($space->fresh()->slug)->toBe('acme-corp');
});

it('releases the slug and preserves it in the deleted slug when a space is deleted', function () {
    $space = Space::factory()->create(['slug' => 'acme']);

    $space->delete();

    $fresh = $space->fresh();

    expect($fresh->slug)->toBeNull()
        ->and($fresh->deleted_slug)->toBe('acme');
});

it('frees the released slug for another space', function () {
    $space = Space::factory()->create(['slug' => 'acme']);
    $space->delete();

    $replacement = Space::factory()->create(['slug' => 'acme']);

    expect($replacement->slug)->toBe('acme');
});

it('excludes a deleted space from the owner space count', function () {
    $user = User::factory()->create();

    Space::factory()->for($user)->create();
    Space::factory()->for($user)->create();

    $deleted = Space::factory()->for($user)->create();
    $deleted->delete();

    expect($user->spaces()->count())->toBe(2);
});

it('includes an archived space in the owner space count', function () {
    $user = User::factory()->create();

    Space::factory()->for($user)->create();
    Space::factory()->for($user)->archived()->create();

    expect($user->spaces()->count())->toBe(2);
});

it('excludes a deleted space from normal queries', function () {
    $space = Space::factory()->create();
    $space->delete();

    expect(Space::query()->count())->toBe(0)
        ->and(Space::query()->withTrashed()->count())->toBe(1);
});

it('lets the recovery path reach a deleted space by opting back in', function () {
    $space = Space::factory()->create();
    $space->delete();

    expect(Space::query()->onlyTrashed()->first())->not->toBeNull()
        ->and(Space::query()->onlyTrashed()->first()->is($space))->toBeTrue();
});

it('does not mark a deleted space dependents as deleted', function () {
    $space = Space::factory()->create();

    $field = SpaceField::factory()->for($space)->create();
    $testimonial = Testimonial::factory()->for($space)->create();
    $embed = Embed::factory()->for($space)->create();

    $space->delete();

    expect(SpaceField::query()->whereKey($field->id)->exists())->toBeTrue()
        ->and(Testimonial::query()->whereKey($testimonial->id)->exists())->toBeTrue()
        ->and(Embed::query()->whereKey($embed->id)->exists())->toBeTrue()
        ->and(Testimonial::query()->whereKey($testimonial->id)->first()->trashed())->toBeFalse();
});

it('starts a space active and rating disabled', function () {
    $space = Space::factory()->create();

    expect($space->status)->toBe(SpaceStatus::Active)
        ->and($space->rating_enabled)->toBeFalse();
});

it('resolves the owning user of a space', function () {
    $user = User::factory()->create();
    $space = Space::factory()->for($user)->create();

    expect($space->user->is($user))->toBeTrue();
});
