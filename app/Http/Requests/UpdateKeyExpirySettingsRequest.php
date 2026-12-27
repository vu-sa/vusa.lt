<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateKeyExpirySettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isSuperAdmin();
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'microsoft_login_expires_on' => ['nullable', 'date_format:Y-m-d'],
            'sharepoint_expires_on' => ['nullable', 'date_format:Y-m-d'],
            'other_keys' => ['present', 'array', 'list', 'max:50'],
            'other_keys.*' => ['array:id,name,expires_on'],
            'other_keys.*.id' => ['nullable', 'string'],
            'other_keys.*.name' => ['required', 'string', 'max:100'],
            'other_keys.*.expires_on' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
