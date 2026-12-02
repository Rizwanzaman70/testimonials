<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Rejects a slug that the application has reserved for itself.
 *
 * The reserved list is read from `config('testimonials.reserved_slugs')`, which
 * is the single source of truth for it. Nothing else in the application keeps
 * a second copy of the list.
 */
final class ReservedSlug implements ValidationRule
{
    /**
     * Determine whether the rule passes.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $reserved = (array) config('testimonials.reserved_slugs', []);

        if (in_array(strtolower($value), array_map('strtolower', $reserved), true)) {
            $fail('The :attribute is reserved and cannot be used.');
        }
    }
}
