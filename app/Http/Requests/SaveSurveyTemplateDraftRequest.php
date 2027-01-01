<?php

namespace App\Http\Requests;

use App\Enums\SurveyTemplateKind;
use App\Http\Requests\Concerns\ValidatesSurveyTree;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SaveSurveyTemplateDraftRequest extends FormRequest
{
    use ValidatesSurveyTree;

    public function rules(): array
    {
        return [
            ...$this->treeRules(),
            'revision' => ['required', 'integer', 'min:0'],
            'settings' => $this->route('surveyTemplate')->kind === SurveyTemplateKind::Survey
                ? ['required', 'array:description,welcome_text,is_anonymous']
                : ['missing'],
            'settings.description' => ['nullable', 'array:lt,en'],
            'settings.description.lt' => ['nullable', 'string'],
            'settings.description.en' => ['nullable', 'string'],
            'settings.welcome_text' => ['nullable', 'array:lt,en'],
            'settings.welcome_text.lt' => ['nullable', 'string'],
            'settings.welcome_text.en' => ['nullable', 'string'],
            'settings.is_anonymous' => ['required_with:settings', 'boolean'],
        ];
    }

    /** @return list<\Closure(Validator): void> */
    public function after(): array
    {
        return [$this->validateTree(...), $this->validateKind(...)];
    }

    private function validateKind(Validator $validator): void
    {
        if ($validator->errors()->isNotEmpty()) {
            return;
        }

        $kind = $this->route('surveyTemplate')->kind;
        if ($kind === SurveyTemplateKind::Survey) {
            return;
        }

        $sections = $validator->validated()['sections'];
        if (count($sections) !== 1) {
            $validator->errors()->add('sections', __('surveys.validation.template_one_section'));

            return;
        }

        if ($kind === SurveyTemplateKind::Question) {
            $section = $sections[0];
            if (count($section['questions']) !== 1 || $section['next']['type'] !== 'next'
                || $section['decides_by'] !== null || $section['branches'] !== []
                || ($section['questions'][0]['visible_if'] ?? null) !== null) {
                $validator->errors()->add('sections', __('surveys.validation.template_one_question'));
            }
        }
    }
}
