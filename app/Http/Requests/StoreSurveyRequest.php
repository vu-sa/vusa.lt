<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesTenantScope;
use Illuminate\Foundation\Http\FormRequest;

class StoreSurveyRequest extends FormRequest
{
    use ValidatesTenantScope;

    protected const string TENANT_PERMISSION = 'surveys.create.padalinys';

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

            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],

            'is_anonymous' => ['boolean'],
            'is_listed' => ['boolean'],
        ];
    }
}
