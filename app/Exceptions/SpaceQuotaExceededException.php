<?php

namespace App\Exceptions;

use App\Models\Plan;
use RuntimeException;

/**
 * Raised when an owner already holds as many spaces as their plan permits.
 *
 * The message is shown to the owner, so it says plainly that nothing they
 * already have is affected — the refusal is about creating one more space, not
 * about the spaces that exist.
 */
class SpaceQuotaExceededException extends RuntimeException
{
    /**
     * Create the exception for the owner that hit the limit.
     */
    public static function make(Plan $plan, int $current): self
    {
        return new self(sprintf(
            'You have reached the limit of %d %s on your %s plan. '
            .'Your existing spaces and testimonials are unaffected — upgrade your plan to create another space.',
            $plan->max_spaces,
            $plan->max_spaces === 1 ? 'space' : 'spaces',
            $plan->name,
        ));
    }
}
