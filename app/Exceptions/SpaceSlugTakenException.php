<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Raised when a slug is taken by the time the space is written.
 *
 * The request validates the slug for uniqueness before the write, but two
 * concurrent creations can both pass that check and reach the database's
 * unique constraint together. The loser of that race gets this exception
 * rather than a raw database error, so the owner is told what happened in the
 * same terms as any other slug conflict.
 */
class SpaceSlugTakenException extends RuntimeException
{
    /**
     * The message shown for a slug that is already taken.
     */
    public const MESSAGE = 'That address is already taken. Please choose another.';

    /**
     * Create the exception for the slug that was already taken.
     */
    public static function make(?string $slug = null): self
    {
        return new self(self::MESSAGE);
    }
}
