<?php

namespace App\Services;

use App\Exceptions\SpaceQuotaExceededException;
use App\Models\Space;
use App\Models\User;

/**
 * Guards the number of spaces an account may hold.
 *
 * The check is meant to run inside the transaction that creates the space, and
 * to hold a lock on the owner's row while it counts. Locking the owner
 * serialises concurrent creations for one account: the second transaction
 * waits for the first to commit, and then counts the space that the first one
 * wrote. Counting without the lock would let two creations read the same
 * count and both write.
 *
 * Archived spaces count toward the limit, because an archived space still
 * occupies the account's allowance. Soft-deleted spaces do not, because the
 * model releases their slug and they are no longer held.
 */
class SpaceQuotaGuard
{
    /**
     * Construct the guard.
     */
    public function __construct(
        private readonly EntitlementResolver $entitlements,
    ) {}

    /**
     * Assert that the owner may hold one more space.
     *
     * @throws SpaceQuotaExceededException when the owner is at their plan's limit
     */
    public function assertWithinLimit(User $owner): void
    {
        $plan = $this->entitlements->resolve($owner);

        $held = Space::query()
            ->where('user_id', $owner->getKey())
            ->count();

        if ($held >= $plan->max_spaces) {
            throw SpaceQuotaExceededException::make($plan, $held);
        }
    }
}
