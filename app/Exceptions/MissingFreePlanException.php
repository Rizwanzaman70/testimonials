<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Raised when the plan catalogue holds no Free plan to fall back to.
 *
 * Without a Free plan there is no floor for the space limit, and falling back
 * to "no limit" would quietly turn the plan limit into an unlimited allowance.
 * The failure is therefore explicit rather than silent.
 */
class MissingFreePlanException extends RuntimeException
{
    /**
     * Create the exception for the missing plan.
     */
    public static function make(): self
    {
        return new self(
            'The plan catalogue holds no Free plan, so no effective plan can be resolved. '
            .'Seed a plan with the slug [free] before resolving entitlements.',
        );
    }
}
