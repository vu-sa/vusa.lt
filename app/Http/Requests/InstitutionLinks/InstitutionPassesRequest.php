<?php

namespace App\Http\Requests\InstitutionLinks;

use App\Enums\AgendaItemTemplate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class InstitutionPassesRequest extends FormRequest
{
    /** @return array<string, mixed> */
    protected function passRules(): array
    {
        $templates = AgendaItemTemplate::passable();
        $rules = ['passes' => ['nullable', 'array:'.implode(',', array_column($templates, 'value'))]];

        foreach ($templates as $template) {
            $key = "passes.{$template->value}";
            $definition = $template->definition();
            $filter = array_find($definition->fields(), fn ($field): bool => $field->key === $definition->passFilterField());

            if ($filter?->options === null) {
                $rules[$key] = ['array', 'size:0'];

                continue;
            }

            $rules[$key] = ['array:'.$filter->key];
            $rules["{$key}.{$filter->key}"] = ['list'];
            $rules["{$key}.{$filter->key}.*"] = ['required', 'string', Rule::enum($filter->options)];
        }

        return $rules;
    }

    /** @return array{passes?: array<string, object>|null} */
    public function passAttributes(): array
    {
        if (! array_key_exists('passes', $this->validated())) {
            return [];
        }

        $passes = $this->validated('passes');

        return ['passes' => $passes ? array_map(fn (array $filter): object => (object) $filter, $passes) : null];
    }
}
