<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Seven digits starting with the entry year; `studentNumber.ts` finds the same. */
class NoStudentNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && preg_match('/(?<!\d)[12]\d{6}(?!\d)/', $value) === 1) {
            $fail('agenda_templates.validation.no_student_number')->translate();
        }
    }
}
