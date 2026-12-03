<?php

use App\Actions\Space\CreateSpaceAction;
use App\Actions\Space\InitialisePredefinedFieldsAction;
use App\Actions\Space\UpdateSpaceAction;
use App\Models\Plan;
use App\Models\Space;
use App\Models\User;
use App\Services\SpaceQuotaGuard;
use App\Support\SpaceSlugConstraint;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * A create action whose write trips a unique constraint that has nothing to
 * do with the slug.
 *
 * The space's public identifier is forced to a value that is already taken, so
 * the database rejects the write on the `spaces_public_id_unique` index. The
 * slug itself is free. A broad "does the message mention a slug?" test would
 * misreport this as a slug conflict, because the interpolated SQL in the
 * exception's message carries the slug value that was bound.
 */
class ConflictingPublicIdCreateSpaceAction extends CreateSpaceAction
{
    public function execute(User $owner, array $attributes): Space
    {
        $taken = Space::factory()->for(User::factory()->create())->create();

        $space = new Space;
        $space->setAttribute('public_id', $taken->publicId());

        return parent::execute($owner, $attributes);
    }
}

/**
 * An update action whose write trips a unique constraint that has nothing to
 * do with the slug.
 */
class ConflictingPublicIdUpdateSpaceAction extends UpdateSpaceAction
{
    public function execute(Space $space, array $attributes): Space
    {
        $taken = Space::factory()->for(User::factory()->create())->create();

        $space->setAttribute('public_id', $taken->publicId());

        return parent::execute($space, $attributes);
    }
}

beforeEach(function () {
    Plan::factory()->free()->create();

    $this->owner = User::factory()->create();
});

it('names the slug index the database actually enforces', function () {
    // The detection depends on the real index name, so the name is read from
    // the database rather than assumed.
    $indexes = collect(DB::select('SHOW INDEX FROM spaces WHERE Non_unique = 0'))
        ->pluck('Key_name')
        ->all();

    expect($indexes)->toContain(SpaceSlugConstraint::INDEX);
});

it('recognises a violation of the slug index', function () {
    $space = Space::factory()->for($this->owner)->create(['slug' => 'taken-index']);

    $exception = null;

    try {
        DB::table('spaces')->insert([
            'user_id' => $this->owner->getKey(),
            'title' => 'Acme',
            'slug' => 'taken-index',
            'public_id' => bin2hex(random_bytes(13)),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    } catch (UniqueConstraintViolationException $caught) {
        $exception = $caught;
    }

    expect($exception)->toBeInstanceOf(UniqueConstraintViolationException::class)
        ->and(SpaceSlugConstraint::isSlugViolation($exception))->toBeTrue();

    $space->forceDelete();
});

it('does not recognise a violation of another index as a slug violation', function () {
    $space = Space::factory()->for($this->owner)->create();

    $exception = null;

    try {
        DB::table('spaces')->insert([
            'user_id' => $this->owner->getKey(),
            'title' => 'Acme',
            'slug' => 'a-slug-that-is-free',
            'public_id' => $space->publicId(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    } catch (UniqueConstraintViolationException $caught) {
        $exception = $caught;
    }

    expect($exception)->toBeInstanceOf(UniqueConstraintViolationException::class)
        ->and($exception->index)->not->toBe(SpaceSlugConstraint::INDEX)
        ->and(SpaceSlugConstraint::isSlugViolation($exception))->toBeFalse();
});

it('does not report an unrelated integrity violation as a slug conflict', function () {
    app()->instance(CreateSpaceAction::class, new ConflictingPublicIdCreateSpaceAction(
        app(SpaceQuotaGuard::class),
        app(InitialisePredefinedFieldsAction::class),
    ));

    $response = $this->actingAs($this->owner)->post(route('spaces.store'), [
        'title' => 'Acme',
        'slug' => 'a-perfectly-fine-slug',
    ]);

    // The write failed on the public identifier, so the failure must not be
    // reported against the slug field: the slug was never taken.
    $response->assertSessionDoesntHaveErrors('slug');
});

it('does not report an unrelated integrity violation as a slug conflict on edit', function () {
    $space = Space::factory()->for($this->owner)->create(['slug' => 'editable-index']);

    app()->instance(UpdateSpaceAction::class, new ConflictingPublicIdUpdateSpaceAction);

    $response = $this->actingAs($this->owner)->patch(route('spaces.update', $space), [
        'title' => 'Acme',
        'slug' => 'another-fine-slug',
    ]);

    $response->assertSessionDoesntHaveErrors('slug');
});
