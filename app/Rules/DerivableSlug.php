<?php

namespace App\Rules;

use App\Support\SpaceSlug;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Rejects a title that yields no slug, when no slug is supplied alongside it.
 *
 * The slug may be left blank on creation, because the server derives one from
 * the title. But a title made only of punctuation yields nothing to derive
 * from, and a blank slug would leave the space with no public address at all.
 * The submission is therefore rejected, and the owner is asked to supply one.
 *
 * The rule reads the title from the request rather than being attached to the
 * title field, because the title may itself be invalid — in that case the
 * title's own error is the one worth showing.
 */
final class DerivableSlug implements ValidationRule
{
    /**
     * Determine whether the rule passes.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $slug = request()->input('slug');

        if (is_string($slug) && $slug !== '') {
            return;
        }

        $title = request()->input('title');

        if (! is_string($title) || $title === '') {
            return;
        }

        if (SpaceSlug::derive($title) === '') {
            $fail('A public address could not be derived from the name. Please supply one.');
        }
    }
}
