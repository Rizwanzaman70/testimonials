<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Validates a hexadecimal colour in the `#RRGGBB` form.
 *
 * The form is deliberately strict: the leading hash is required, the value is
 * exactly six hexadecimal digits, and nothing else is accepted. Named CSS
 * colours, three-digit shorthand, alpha-channel notation and `rgb()` functions
 * are all rejected, because the stored value is written straight into a
 * `style` attribute by the embed renderer and an unconstrained string there is
 * a markup-injection surface.
 */
final class HexColor implements ValidationRule
{
    /**
     * The accepted form: a leading hash followed by exactly six hexadecimal digits.
     */
    private const PATTERN = '/^#[0-9a-fA-F]{6}$/';

    /**
     * Determine whether the rule passes.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match(self::PATTERN, $value) !== 1) {
            $fail('The :attribute must be a hexadecimal colour in the form #RRGGBB.');
        }
    }
}
