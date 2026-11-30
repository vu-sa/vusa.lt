<?php

namespace App\Http\Requests;

use App\Enums\SurveyQuestionType;
use App\Http\Requests\Concerns\ValidatesSurveyQuestions;
use App\Http\Requests\Concerns\ValidatesTenantScope;
use App\Services\ModelAuthorizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreSurveyQuestionTemplateRequest extends FormRequest
{
    use ValidatesSurveyQuestions, ValidatesTenantScope;

    protected const string TENANT_PERMISSION = 'surveys.create.padalinys';

    protected const string GLOBAL_PERMISSION = 'surveys.create.*';

    public function authorize(ModelAuthorizer $authorizer): bool
    {
        $tenantId = $this->input('tenant_id', $this->route('surveyQuestionTemplate')?->tenant_id);

        return $tenantId !== null || $authorizer->allows($this->user(), static::GLOBAL_PERMISSION);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'tenant_id' => ['nullable', 'integer', 'exists:tenants,id', $this->tenantIdInAuthorizedScope(static::TENANT_PERMISSION)],
            ...$this->questionRules(),
            'category' => ['required', 'array:lt,en'],
            'category.lt' => ['required', 'string', 'max:255'],
            'category.en' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
            'order' => ['integer', 'min:0', 'max:4294967295'],
        ];
    }

    /** @return list<\Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isEmpty()) {
                $this->validateQuestionCodes($validator, $validator->validated());
            }
        }];
    }

    /** @return array<string, mixed> */
    public function attributesForTemplate(): array
    {
        $attributes = $this->validated();

        if (! SurveyQuestionType::from($attributes['type'])->hasOptions()) {
            $attributes['options'] = null;
        }

        return $attributes;
    }
}
