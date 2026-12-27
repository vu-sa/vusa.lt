<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A name typed by the public ends up in mails, so it is one line without links or markup.
 * Single-word names and initials are fine, unlike FullPersonName.
 */
class PlainName implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('~[^\P{Cc}\t]|[\p{Zl}\p{Zp}\[\]<>{}|\\\\`*_#]|://|www\.~ui', $value) !== 0) {
            $fail('validation.regex')->translate();
        }
    }
}
