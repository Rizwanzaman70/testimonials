<?php

namespace App\Actions\Space;

use App\Exceptions\SpaceSlugTakenException;
use App\Models\Space;
use App\Models\User;
use App\Services\SpaceQuotaGuard;
use App\Support\SpaceSlug;
use App\Support\SpaceSlugConstraint;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class CreateSpaceAction
{
    /**
     * Construct the action.
     */
    public function __construct(
        private readonly SpaceQuotaGuard $quota,
        private readonly InitialisePredefinedFieldsAction $initialiseFields,
    ) {}

    /**
     * Create a space for the given owner.
     *
     * The whole write happens in one transaction. The owner's row is locked
     * first, so that concurrent creations for one account are serialised
     * against each other; the entitlement is resolved inside that lock, so the
     * limit applied is the plan resolved; and the predefined field definitions
     * are created in the same transaction, so a failure there leaves neither
     * the space nor its fields behind.
     *
     * The public identifier is never written here — the model generates it.
     *
     * @param  array{title: string, subtitle?: string|null, prompt?: string|null, slug?: string|null}  $attributes
     */
    public function execute(User $owner, array $attributes): Space
    {
        try {
            return DB::transaction(function () use ($owner, $attributes): Space {
                $lockedOwner = User::query()
                    ->lockForUpdate()
                    ->whereKey($owner->getKey())
                    ->firstOrFail();

                $this->quota->assertWithinLimit($lockedOwner);

                $space = Space::query()->create([
                    'user_id' => $lockedOwner->getKey(),
                    'title' => $attributes['title'],
                    'subtitle' => $attributes['subtitle'] ?? null,
                    'prompt' => $attributes['prompt'] ?? null,
                    'slug' => $this->resolveSlug($attributes['title'], $attributes['slug'] ?? null),
                ]);

                $this->initialiseFields->execute($space);

                return $space;
            });
        } catch (UniqueConstraintViolationException $exception) {
            // The request checked the slug for uniqueness before the write, but
            // two concurrent creations can both pass that check and reach the
            // unique constraint together. The loser of that race is told the
            // slug is taken, in the same terms as any other conflict.
            if (SpaceSlugConstraint::isSlugViolation($exception)) {
                throw SpaceSlugTakenException::make($attributes['slug'] ?? null);
            }

            throw $exception;
        }
    }

    /**
     * Determine the slug the space is created with.
     *
     * A slug the owner supplied is used as given; the request has already
     * checked that it is well-formed, unique and not reserved. A slug the
     * owner did not supply is derived from the title and made unique.
     */
    private function resolveSlug(string $title, ?string $slug): string
    {
        if ($slug !== null && $slug !== '') {
            return $slug;
        }

        $derived = SpaceSlug::derive($title);

        return SpaceSlug::makeUnique(
            $derived,
            fn (string $candidate): bool => Space::withTrashed()->where('slug', $candidate)->exists(),
        );
    }
}
