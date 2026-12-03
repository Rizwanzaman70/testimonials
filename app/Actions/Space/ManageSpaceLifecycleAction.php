<?php

namespace App\Actions\Space;

use App\Enums\SpaceStatus;
use App\Exceptions\SpaceQuotaExceededException;
use App\Models\Space;
use App\Models\User;
use App\Services\EntitlementResolver;
use App\Services\RetentionService;
use App\Services\SpaceQuotaGuard;
use App\Support\SpaceSlug;
use App\Support\SpaceSlugConstraint;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageSpaceLifecycleAction
{
    public function __construct(
        private SpaceQuotaGuard $quota,
        private EntitlementResolver $entitlements,
        private RetentionService $retention,
    ) {}

    /** @param array<string, mixed> $data */
    public function execute(User $owner, int $spaceId, array $data): void
    {
        try {
            DB::transaction(function () use ($owner, $spaceId, $data): void {
                $lockedOwner = User::query()->lockForUpdate()->findOrFail($owner->id);
                $space = $lockedOwner->spaces()->withTrashed()->lockForUpdate()->findOrFail($spaceId);
                $operation = $data['operation'];

                if ($space->trashed()) {
                    if ($operation === 'restore') {
                        $this->restore($lockedOwner, $space);

                        return;
                    }

                    abort_unless($operation === 'purge', 404);
                    $this->retention->purgeSpace($space, $data['impact']);

                    return;
                }

                match ($operation) {
                    'archive' => $space->update(['status' => SpaceStatus::Archived]),
                    'unarchive' => $space->update(['status' => SpaceStatus::Active]),
                    'delete' => $space->delete(),
                    default => abort(404),
                };
            });
        } catch (SpaceQuotaExceededException $exception) {
            throw ValidationException::withMessages(['operation' => $exception->getMessage()]);
        } catch (UniqueConstraintViolationException $exception) {
            if (! SpaceSlugConstraint::isSlugViolation($exception)) {
                throw $exception;
            }

            throw ValidationException::withMessages(['operation' => 'The collection address was taken during restoration. Please retry.']);
        }
    }

    private function restore(User $owner, Space $space): void
    {
        if ($space->deleted_at?->lte(RetentionService::cutoff())) {
            throw ValidationException::withMessages(['operation' => 'The recovery period for this Space has ended.']);
        }

        $this->quota->assertWithinLimit($owner);
        $plan = $this->entitlements->resolve($owner);
        if ($space->testimonials()->count() > $plan->max_testimonials_per_space) {
            throw ValidationException::withMessages(['operation' => 'This Space has more testimonials than your current plan allows. Upgrade to restore it.']);
        }

        $base = $space->deleted_slug ?? SpaceSlug::derive($space->title);
        if ($base === '') {
            $base = 'restored-space';
        }

        $reserved = config('testimonials.reserved_slugs');
        $space->slug = SpaceSlug::makeUnique($base, fn (string $slug): bool => in_array($slug, $reserved, true)
            || Space::withTrashed()->where('slug', $slug)->exists());
        $space->deleted_slug = null;
        $space->restore();
    }
}
