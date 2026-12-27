<?php

namespace App\Http\Requests\Api\Admin;

use App\Enums\UserSearchPurpose;
use App\Http\Requests\Concerns\NormalizesBooleanFlags;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserSearchRequest extends FormRequest
{
    use NormalizesBooleanFlags;

    #[\Override]
    protected function prepareForValidation(): void
    {
        $this->normalizeBooleanFlags('include_former');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => 'required|string|min:2',
            'purpose' => ['required', Rule::enum(UserSearchPurpose::class)],
            'include_former' => 'nullable|boolean',
        ];
    }
}
