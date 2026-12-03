<?php

namespace App\Support;

use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Identifies the `spaces.slug` uniqueness violation among database errors.
 *
 * A space write can fail on more than one unique constraint, and only the slug
 * one may be reported back to the owner as a slug conflict. Every other
 * violation — the public identifier, a foreign key, a not-null column — has to
 * keep its own identity, because reporting it as "that address is taken" would
 * hide a real fault behind a misleading message.
 *
 * The check is made against the *name of the index that was violated*, which
 * the database driver reports directly. It is deliberately not made against the
 * exception's message: the message is assembled from the driver's own text and
 * from the interpolated SQL, so a substring test over it would match any
 * error whose text merely mentions the word "slug" — including a violation on
 * an unrelated column whose SQL happened to bind a slug value.
 */
final class SpaceSlugConstraint
{
    /**
     * The name of the unique index on `spaces.slug`.
     */
    public const INDEX = 'spaces_slug_unique';

    /**
     * Determine whether the given violation is about the slug.
     *
     * The index name is compared exactly. A driver that cannot name the index
     * leaves the name null, and a null name is not treated as a match: an
     * unnamed violation is an unknown violation, and reporting it as a slug
     * conflict would be a guess.
     */
    public static function isSlugViolation(UniqueConstraintViolationException $exception): bool
    {
        return $exception->index === self::INDEX;
    }
}
