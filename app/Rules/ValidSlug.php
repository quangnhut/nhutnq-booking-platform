<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A business slug: 3–63 lowercase letters, digits and single hyphens, not a reserved word.
 * Uniqueness is checked separately with Rule::unique.
 */
class ValidSlug implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $value) !== 1) {
            $fail('The :attribute may only contain lowercase letters, numbers and single hyphens.');

            return;
        }

        if (strlen($value) < 3 || strlen($value) > 63) {
            $fail('The :attribute must be between 3 and 63 characters.');

            return;
        }

        /** @var list<string> $reserved */
        $reserved = config('booking.reserved_slugs');

        if (in_array($value, $reserved, true)) {
            $fail('The :attribute is reserved.');
        }
    }
}
