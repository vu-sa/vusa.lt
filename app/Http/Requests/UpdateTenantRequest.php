<?php

namespace App\Http\Requests;

use App\Enums\TenantType;
use App\Models\Tenant;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateTenantRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'fullname' => 'required|string|max:100|unique:tenants,fullname,'.$this->tenant->id,
            'shortname' => 'required|string|max:100|unique:tenants,shortname,'.$this->tenant->id,
            'type' => ['required', new Enum(TenantType::class)],
            'alias' => ['sometimes', 'required', 'string', 'max:20', 'regex:'.Tenant::ALIAS_PATTERN, 'unique:tenants,alias,'.$this->tenant->id],
            'shortname_vu' => 'nullable|string|max:125|unique:tenants,shortname_vu,'.$this->tenant->id,
            'primary_institution_id' => ['nullable', Rule::exists('institutions', 'id')->withoutTrashed()->where('tenant_id', $this->tenant->id)],
            'goals_enabled' => ['sometimes', 'boolean'],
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
}
