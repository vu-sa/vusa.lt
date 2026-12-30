<?php

namespace App\Http\Requests;

use App\Rules\SafeUrl;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Self-service profile fields only — never name (super admins rename people, which keeps
 * name matching trustworthy for merges) or email/password, which have their own flows.
 */
class UpdateUserSettingsRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'phone' => ['nullable', 'string', 'max:255'],
            'facebook_url' => ['nullable', 'string', 'max:255', new SafeUrl],
            'pronouns' => ['nullable', 'array'],
            'show_pronouns' => ['nullable', 'boolean'],
        ];
    }
}
