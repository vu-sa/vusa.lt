<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class FullPersonName implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $word = "[\\p{L}]+(?:[-'’][\\p{L}]+)*";
        $twoLetters = "(?=\\p{L}[-'’]?\\p{L})";

        if (! is_string($value) || preg_match("~(*UCP)\\A{$twoLetters}{$word}(?:\\h+{$twoLetters}{$word})+\\z~u", trim($value)) !== 1) {
            $fail('agenda_templates.validation.full_person_name')->translate();
        }
    }
}
