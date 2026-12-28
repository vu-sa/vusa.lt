<?php

namespace App\Http\Requests\Concerns;

use Closure;

trait ValidatesFormChoices
{
    /**
     * A choice may have an empty value: an answered field keeps the ones it already has.
     *
     * @return array<string, mixed>
     */
    protected function choiceRules(): array
    {
        return [
            'form_fields.*.options' => 'nullable|list',
            'form_fields.*.options.*' => 'array:value,label',
            'form_fields.*.options.*.value' => ['present', 'nullable', function (string $attribute, mixed $value, Closure $fail): void {
                if (! is_string($value) && ! is_int($value) && ! is_float($value)) {
                    $fail('validation.string')->translate();
                }
            }],
            'form_fields.*.options.*.label' => 'present|array:lt,en',
            'form_fields.*.options.*.label.*' => 'nullable|string',
        ];
    }
}
