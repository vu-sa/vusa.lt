<?php

namespace App\Http\Requests;

use App\Actions\GenerateInstitutionAlias;
use App\Enums\TenantType;
use App\Models\Tenant;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class StoreTenantRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'fullname' => ['required', 'string', 'max:100', 'unique:tenants,fullname',
                Rule::when($this->boolean('create_institution'), [Rule::unique('institutions', 'name->lt')->withoutTrashed()])],
            'shortname' => ['required', 'string', 'max:100', 'unique:tenants,shortname',
                Rule::when($this->boolean('create_institution'), [Rule::unique('institutions', 'short_name->lt')->withoutTrashed()])],
            'type' => ['required', new Enum(TenantType::class)],
            'alias' => ['required', 'string', 'max:20', 'regex:'.Tenant::ALIAS_PATTERN, 'unique:tenants,alias', $this->freeForInstitution(...)],
            'shortname_vu' => 'nullable|string|max:125|unique:tenants,shortname_vu',
            'primary_institution_id' => ['prohibited'],
            'goals_enabled' => ['sometimes', 'boolean'],
            'create_institution' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    #[\Override]
    public function messages(): array
    {
        return ['alias.regex' => __('forms.validation.tenant_alias_format')];
    }

    /** The new institution takes the same alias, so a reserved, used or still redirecting one is refused. */
    private function freeForInstitution(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->boolean('create_institution') && is_string($value) && GenerateInstitutionAlias::execute($value, null) !== $value) {
            $fail('validation.unique')->translate(['attribute' => __('validation.attributes.alias')]);
        }
    }
}
