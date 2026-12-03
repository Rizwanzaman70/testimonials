<?php

namespace App\Policies;

use App\Models\Space;
use App\Models\User;

/**
 * Authorises the owner-facing operations on a space.
 *
 * A space belongs to exactly one account. Every owner-facing operation is
 * authorised against that owner and denied to everyone else, so that a space
 * belonging to another account is neither readable nor writable.
 */
class SpacePolicy
{
    /**
     * Determine whether the user can view the space.
     */
    public function view(User $user, Space $space): bool
    {
        return $this->owns($user, $space);
    }

    /**
     * Determine whether the user can update the space.
     */
    public function update(User $user, Space $space): bool
    {
        return $this->owns($user, $space);
    }

    /**
     * Determine whether the user can delete the space.
     */
    public function delete(User $user, Space $space): bool
    {
        return $this->owns($user, $space);
    }

    /**
     * Determine whether the user owns the space.
     */
    private function owns(User $user, Space $space): bool
    {
        return $space->user_id === $user->getKey();
    }
}
