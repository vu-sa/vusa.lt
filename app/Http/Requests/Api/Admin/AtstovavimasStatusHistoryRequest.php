<?php

namespace App\Http\Requests\Api\Admin;

use Illuminate\Contracts\Validation\ValidationRule;

class AtstovavimasStatusHistoryRequest extends AtstovavimasInstitutionScopeRequest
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
            'days' => ['nullable', 'integer', 'min:7', 'max:180'],
        ];
    }
}
