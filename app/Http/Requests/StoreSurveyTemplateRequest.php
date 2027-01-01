<?php

namespace App\Http\Requests;

use App\Enums\SurveyTemplateKind;
use App\Http\Requests\Concerns\ValidatesTenantScope;
use App\Services\ModelAuthorizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSurveyTemplateRequest extends FormRequest
{
    use ValidatesTenantScope;

    protected const string TENANT_PERMISSION = 'surveys.create.padalinys';

    protected const string GLOBAL_PERMISSION = 'surveys.create.*';

    public function authorize(ModelAuthorizer $authorizer): bool
    {
        $tenantId = $this->input('tenant_id', $this->route('surveyTemplate')?->tenant_id);

        return $tenantId !== null || $authorizer->allows($this->user(), static::GLOBAL_PERMISSION);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'tenant_id' => ['nullable', 'integer', 'exists:tenants,id', $this->tenantIdInAuthorizedScope(static::TENANT_PERMISSION)],
            'kind' => $this->kindRules(),
            'name' => ['required', 'array:lt,en'],
            'name.lt' => ['required', 'string', 'max:255'],
            'name.en' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'array:lt,en'],
            'category.lt' => ['nullable', 'string', 'max:255'],
            'category.en' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ];
    }

    protected function kindRules(): array
    {
        return ['required', Rule::enum(SurveyTemplateKind::class)];
    }
}
