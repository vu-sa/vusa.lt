<?php

namespace App\Http\Requests\Concerns;

use App\Enums\SurveyQuestionType;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

trait ValidatesSurveyQuestions
{
    /** @return array<string, array<int, mixed>> */
    protected function questionRules(string $prefix = ''): array
    {
        return [
            $prefix.'title' => ['required', 'string', 'max:20', 'regex:/\A[A-Za-z][A-Za-z0-9]*\z/'],
            $prefix.'type' => ['required', Rule::enum(SurveyQuestionType::class)],
            $prefix.'group_name' => ['required', 'array:lt,en'],
            $prefix.'group_name.lt' => ['required', 'string', 'max:255'],
            $prefix.'group_name.en' => ['nullable', 'string', 'max:255'],
            $prefix.'question' => ['required', 'array:lt,en'],
            $prefix.'question.lt' => ['required', 'string'],
            $prefix.'question.en' => ['nullable', 'string'],
            $prefix.'help' => ['nullable', 'array:lt,en'],
            $prefix.'help.lt' => ['nullable', 'string'],
            $prefix.'help.en' => ['nullable', 'string'],
            $prefix.'is_required' => ['boolean'],
            $prefix.'options' => ['nullable', 'array', 'list', 'max:50'],
            $prefix.'options.*' => ['required', 'array:code,label'],
            $prefix.'options.*.code' => ['required', 'string', 'max:20', 'regex:/\A[A-Za-z0-9]+\z/'],
            $prefix.'options.*.label' => ['required', 'array:lt,en'],
            $prefix.'options.*.label.lt' => ['required', 'string', 'max:255'],
            $prefix.'options.*.label.en' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function validateAnswerCodes(Validator $validator, array $question, string $prefix = ''): void
    {
        $type = SurveyQuestionType::from($question['type']);

        if (! $type->hasOptions()) {
            return;
        }

        $options = $question['options'] ?? [];
        if ($options === []) {
            $validator->errors()->add($prefix.'options', __('surveys.validation.options_required'));

            return;
        }

        $seen = [];
        foreach ($options as $index => $option) {
            $code = strtolower($option['code']);
            $field = $prefix."options.{$index}.code";

            if (isset($seen[$code])) {
                $validator->errors()->add($field, __('surveys.validation.duplicate_option_codes'));
            }

            if ($type === SurveyQuestionType::List && strlen($code) > 5) {
                $validator->errors()->add($field, __('surveys.validation.list_option_code_length'));
            }

            $seen[$code] = true;
        }
    }
}
