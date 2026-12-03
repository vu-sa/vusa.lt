<?php

namespace App\Http\Requests\Api\Admin;

use App\Rules\SoftDeleteRules;
use Illuminate\Contracts\Validation\ValidationRule;

class AtstovavimasStatusHistoryRequest extends AtstovavimasTenantRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'institution_type_ids' => ['sometimes', 'required', 'array', 'list', 'max:100'],
            'institution_type_ids.*' => ['integer', 'distinct', SoftDeleteRules::existsLive('institution_types')],
            'days' => ['nullable', 'integer', 'min:7', 'max:180'],
        ];
    }
}
