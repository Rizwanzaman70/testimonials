<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Derives and de-duplicates a space's slug.
 *
 * Both methods are pure functions: they touch no database and read no
 * configuration, so the slug a space receives never depends on anything but
 * the title it was derived from and the slugs already in use.
 */
final class SpaceSlug
{
    /**
     * The longest a slug may be, matching the `spaces.slug` column width.
     */
    public const MAX_LENGTH = 120;

    /**
     * Derive a slug from a title.
     *
     * The title is lowercased, its letters and digits are kept, everything else
     * collapses to a single hyphen, and leading and trailing hyphens are
     * removed. A title that yields nothing returns an empty string, so that
     * the caller can ask the owner for a slug rather than invent one.
     */
    public static function derive(string $title): string
    {
        $slug = Str::of($title)
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', '-')
            ->trim('-')
            ->limit(self::MAX_LENGTH, '')
            ->trim('-')
            ->value();

        return $slug;
    }

    /**
     * Make a derived slug unique by appending a numeric suffix.
     *
     * The suggestion says only that the slug is taken, never who holds it.
     * The suffix is added without exceeding the column width: when the base is
     * too long it is shortened on a hyphen boundary, so that the result still
     * reads as a slug rather than as a truncated word.
     *
     * @param  callable(string): bool  $isTaken  Whether the given slug is already in use
     */
    public static function makeUnique(string $slug, callable $isTaken): string
    {
        if (! $isTaken($slug)) {
            return $slug;
        }

        $suffix = 2;

        do {
            $candidate = self::withSuffix($slug, $suffix);

            $suffix++;
        } while ($isTaken($candidate));

        return $candidate;
    }

    /**
     * Append the given numeric suffix to the slug, within the column width.
     */
    private static function withSuffix(string $slug, int $suffix): string
    {
        $suffix = (string) $suffix;

        $available = self::MAX_LENGTH - strlen($suffix) - 1;

        if (strlen($slug) <= $available) {
            return $slug.'-'.$suffix;
        }

        $base = substr($slug, 0, $available);

        // Cut back to the last hyphen so the shortened slug does not end mid-word.
        $hyphen = strrpos($base, '-');

        if ($hyphen !== false && $hyphen > 0) {
            $base = substr($base, 0, $hyphen);
        }

        return $base.'-'.$suffix;
    }
}
