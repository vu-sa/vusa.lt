<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesTenantScope;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

class StoreSurveyRequest extends FormRequest
{
    use ValidatesTenantScope;

    protected const string TENANT_PERMISSION = 'surveys.create.padalinys';

    #[\Override]
    protected function prepareForValidation(): void
    {
        $timezone = config('app.timezone');

        foreach (['starts_at', 'ends_at'] as $field) {
            if (Validator::make($this->only($field), [$field => 'required|string|date'])->passes()) {
                $this->merge([
                    $field => Carbon::parse($this->input($field), $timezone)->setTimezone($timezone)->toDateTimeString(),
                ]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tenant_id' => ['required', 'integer', 'exists:tenants,id', $this->tenantIdInAuthorizedScope(static::TENANT_PERMISSION)],

            'name' => ['required', 'array:lt,en'],
            'name.lt' => ['required', 'string', 'max:255'],
            'name.en' => ['nullable', 'string', 'max:255'],

            'description' => ['nullable', 'array:lt,en'],
            'description.lt' => ['nullable', 'string'],
            'description.en' => ['nullable', 'string'],

            'welcome_text' => ['nullable', 'array:lt,en'],
            'welcome_text.lt' => ['nullable', 'string'],
            'welcome_text.en' => ['nullable', 'string'],

            'starts_at' => ['bail', 'nullable', 'string', 'date', 'after_or_equal:1900-01-01', 'before:2101-01-01'],
            'ends_at' => ['bail', 'nullable', 'string', 'date', 'after_or_equal:1900-01-01', 'before:2101-01-01', 'after:starts_at'],

            'is_anonymous' => ['boolean'],
            'is_listed' => ['boolean'],
            ...$this->templateRules(),
        ];
    }

    protected function templateRules(): array
    {
        return ['survey_template_version_id' => ['nullable', 'ulid']];
    }
}
