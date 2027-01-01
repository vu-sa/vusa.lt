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
            $prefix.'question' => ['required', 'array:lt,en'],
            $prefix.'question.lt' => ['required', 'string'],
            $prefix.'question.en' => ['nullable', 'string'],
            $prefix.'help' => ['nullable', 'array:lt,en'],
            $prefix.'help.lt' => ['nullable', 'string'],
            $prefix.'help.en' => ['nullable', 'string'],
            $prefix.'is_required' => ['boolean'],
            ...$this->labelledRules($prefix.'options'),
            ...$this->labelledRules($prefix.'rows'),
            $prefix.'has_other' => ['boolean'],
            $prefix.'number_min' => ['nullable', 'numeric', 'decimal:0,4', 'between:-999999999,999999999'],
            $prefix.'number_max' => ['nullable', 'numeric', 'decimal:0,4', 'between:-999999999,999999999'],
            $prefix.'is_integer' => ['boolean'],
        ];
    }

    /** @return array<string, list<string>> */
    private function labelledRules(string $field): array
    {
        return [
            $field => ['nullable', 'array', 'list', 'max:50'],
            $field.'.*' => ['required', 'array:code,label'],
            $field.'.*.code' => ['required', 'string', 'max:20', 'regex:/\A[A-Za-z0-9]+\z/'],
            $field.'.*.label' => ['required', 'array:lt,en'],
            $field.'.*.label.lt' => ['required', 'string', 'max:255'],
            $field.'.*.label.en' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function validateQuestionCodes(Validator $validator, array $question, string $prefix = ''): void
    {
        $title = strtolower($question['title']);
        if (preg_match('/^q[0-9]/', $title) || in_array($title, [
            'id', 'token', 'submitdate', 'lastpage', 'startlanguage', 'seed', 'startdate',
            'datestamp', 'ipaddr', 'refurl', 'quota_exit', 'other', 'time', 'comment',
        ], true)) {
            $validator->errors()->add($prefix.'title', __('surveys.validation.reserved_code'));
        }

        $type = SurveyQuestionType::from($question['type']);

        if ($type->hasOptions()) {
            $this->validateLabelledCodes($validator, $question['options'] ?? [], $prefix.'options', 'options_required', $type->hasAnswerOptions());
        }

        if ($type->hasRows()) {
            $this->validateLabelledCodes($validator, $question['rows'] ?? [], $prefix.'rows', 'rows_required');
        }

        if ($type->hasScale()) {
            $this->validateScale($validator, $question['options'] ?? [], $prefix.'options');
        }

        if ($type === SurveyQuestionType::Number && isset($question['number_min'], $question['number_max'])) {
            [$minimum, $maximum] = [(float) $question['number_min'], (float) $question['number_max']];

            if ($question['is_integer'] ?? false) {
                [$minimum, $maximum] = [ceil($minimum), floor($maximum)];
            }

            if ($minimum > $maximum) {
                $validator->errors()->add($prefix.'number_max', __('surveys.validation.number_range'));
            }
        }
    }

    private function validateLabelledCodes(Validator $validator, array $items, string $field, string $requiredMessage, bool $shortCodes = false): void
    {
        if ($items === []) {
            $validator->errors()->add($field, __("surveys.validation.{$requiredMessage}"));

            return;
        }

        $seen = [];
        foreach ($items as $index => $item) {
            $code = strtolower($item['code']);
            $path = "{$field}.{$index}.code";

            if (in_array($code, ['other', 'otherchecked', 'time', 'comment'], true)) {
                $validator->errors()->add($path, __('surveys.validation.reserved_code'));
            }

            if (isset($seen[$code])) {
                $validator->errors()->add($path, __('surveys.validation.duplicate_option_codes'));
            }

            if ($shortCodes && strlen($code) > 5) {
                $validator->errors()->add($path, __('surveys.validation.list_option_code_length'));
            }

            $seen[$code] = true;
        }
    }

    /** Averages and "at least" rules read the code as the point, so points count from 1 and only the last may be "no opinion". */
    private function validateScale(Validator $validator, array $options, string $field): void
    {
        $codes = array_column($options, 'code');
        if (end($codes) === SurveyQuestionType::NO_OPINION) {
            array_pop($codes);
        }

        if (count($codes) < 2 || count($codes) > 10 || $codes !== array_map(strval(...), range(1, count($codes)))) {
            $validator->errors()->add($field, __('surveys.validation.scale_codes'));
        }
    }
}
